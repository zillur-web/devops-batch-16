<?php

namespace Tests\Feature\Api;

use App\Models\Exam;
use App\Models\ExamCategory;
use App\Models\Package;
use App\Models\PaymentTransaction;
use App\Models\Question;
use App\Models\Subject;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_inactive_user_cannot_login_or_use_api(): void
    {
        $user = User::factory()->create([
            'email' => 'inactive@studyaid.test',
            'password' => 'password',
            'status' => 'inactive',
        ]);
        $user->assignRole('student');

        $this->postJson('/api/v1/auth/login', [
            'email' => 'inactive@studyaid.test',
            'password' => 'password',
        ])->assertStatus(422);

        $user->update(['status' => 'active']);
        Sanctum::actingAs($user);
        $user->update(['status' => 'inactive']);

        $this->getJson('/api/v1/me/dashboard')->assertForbidden();
    }

    public function test_webhook_rejects_invalid_secret_and_unknown_gateway(): void
    {
        $student = User::factory()->create(['status' => 'active']);
        $student->assignRole('student');
        $package = Package::query()->create([
            'name' => 'Sec Pack',
            'slug' => 'sec-pack',
            'price' => 10,
            'status' => 'active',
            'access_type' => 'exam_bundle',
        ]);
        $payment = PaymentTransaction::query()->create([
            'user_id' => $student->id,
            'package_id' => $package->id,
            'reference' => 'SASECTEST001',
            'amount' => 10,
            'currency' => 'BDT',
            'gateway' => 'manual',
            'status' => 'pending',
        ]);

        $this->postJson('/api/v1/payments/webhook/manual', [
            'reference' => $payment->reference,
            'status' => 'success',
            'secret' => 'wrong-secret',
        ])->assertOk()->assertJsonPath('data.status', 'pending');

        $this->postJson('/api/v1/payments/webhook/unknown-gw', [
            'reference' => $payment->reference,
            'status' => 'success',
            'secret' => 'x',
        ])->assertNotFound();
    }

    public function test_api_responses_include_security_headers(): void
    {
        $this->getJson('/api/v1/packages')
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN');
    }

    public function test_paid_exam_still_requires_verified_payment_not_client_claim(): void
    {
        $student = User::factory()->create(['status' => 'active']);
        $student->assignRole('student');

        $category = ExamCategory::query()->create([
            'name' => 'Medical',
            'slug' => 'medical-sec',
            'status' => 'active',
        ]);
        $subject = Subject::query()->create([
            'exam_category_id' => $category->id,
            'name' => 'Biology',
            'code' => 'BIO-SEC',
            'status' => 'active',
        ]);
        $q = Question::query()->create([
            'subject_id' => $subject->id,
            'type' => 'text',
            'question_text' => 'Secure?',
            'difficulty' => 'easy',
            'default_marks' => 1,
            'content_hash' => hash('sha256', 'sec-q'),
            'status' => 'active',
        ]);
        $q->options()->createMany([
            ['label' => 'A', 'option_text' => 'Yes', 'is_correct' => true, 'sort_order' => 0],
            ['label' => 'B', 'option_text' => 'No', 'is_correct' => false, 'sort_order' => 1],
        ]);

        $exam = Exam::query()->create([
            'exam_category_id' => $category->id,
            'name' => 'Paid Secure Exam',
            'slug' => 'paid-secure-exam',
            'duration_minutes' => 10,
            'total_questions' => 1,
            'total_marks' => 1,
            'pass_marks' => 1,
            'max_attempts' => 1,
            'is_free' => false,
            'question_mode' => 'fixed',
            'status' => 'published',
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addDay(),
        ]);
        $exam->rules()->create([
            'marks_per_correct' => 1,
            'duration_minutes' => 10,
            'max_attempts' => 1,
            'pass_marks' => 1,
        ]);
        $exam->fixedQuestions()->attach([$q->id => ['marks' => 1, 'sort_order' => 0]]);

        Sanctum::actingAs($student);
        $this->postJson('/api/v1/exams/'.$exam->id.'/start')->assertStatus(422);
    }
}
