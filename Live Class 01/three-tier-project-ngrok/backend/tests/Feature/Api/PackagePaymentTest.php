<?php

namespace Tests\Feature\Api;

use App\Models\Exam;
use App\Models\ExamCategory;
use App\Models\Package;
use App\Models\PackagePurchase;
use App\Models\PaymentTransaction;
use App\Models\Question;
use App\Models\Subject;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PackagePaymentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    /**
     * @return array{student: User, exam: Exam, package: Package}
     */
    private function preparePaidExam(): array
    {
        $student = User::factory()->create(['status' => 'active']);
        $student->assignRole('student');

        $category = ExamCategory::query()->create([
            'name' => 'Medical',
            'slug' => 'medical-pay',
            'status' => 'active',
        ]);
        $subject = Subject::query()->create([
            'exam_category_id' => $category->id,
            'name' => 'Biology',
            'code' => 'BIO-PAY',
            'status' => 'active',
        ]);
        $q = Question::query()->create([
            'subject_id' => $subject->id,
            'type' => 'text',
            'question_text' => 'ATP is made in?',
            'difficulty' => 'easy',
            'default_marks' => 1,
            'content_hash' => hash('sha256', 'pay-q1'),
            'status' => 'active',
        ]);
        $q->options()->createMany([
            ['label' => 'A', 'option_text' => 'Mitochondria', 'is_correct' => true, 'sort_order' => 0],
            ['label' => 'B', 'option_text' => 'Ribosome', 'is_correct' => false, 'sort_order' => 1],
        ]);

        $exam = Exam::query()->create([
            'exam_category_id' => $category->id,
            'name' => 'Paid Exam',
            'slug' => 'paid-exam',
            'duration_minutes' => 20,
            'total_questions' => 1,
            'total_marks' => 1,
            'pass_marks' => 1,
            'max_attempts' => 2,
            'is_free' => false,
            'question_mode' => 'fixed',
            'status' => 'published',
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addDays(5),
        ]);
        $exam->rules()->create([
            'marks_per_correct' => 1,
            'duration_minutes' => 20,
            'max_attempts' => 2,
            'pass_marks' => 1,
            'shuffle_questions' => false,
            'shuffle_options' => false,
        ]);
        $exam->fixedQuestions()->attach([$q->id => ['marks' => 1, 'sort_order' => 0]]);

        $package = Package::query()->create([
            'name' => 'Paid Access',
            'slug' => 'paid-access',
            'price' => 100,
            'discount_amount' => 10,
            'discount_percent' => 0,
            'duration_days' => 30,
            'access_type' => 'exam_bundle',
            'status' => 'active',
        ]);
        $package->exams()->attach($exam->id);

        return compact('student', 'exam', 'package');
    }

    public function test_paid_exam_blocked_without_purchase_then_allowed_after_payment(): void
    {
        ['student' => $student, 'exam' => $exam, 'package' => $package] = $this->preparePaidExam();
        Sanctum::actingAs($student);

        $this->postJson('/api/v1/exams/'.$exam->id.'/start')
            ->assertStatus(422)
            ->assertJsonPath('errors.exam.0', 'This paid exam requires an active package purchase.');

        $purchase = $this->postJson('/api/v1/packages/'.$package->id.'/purchase')
            ->assertCreated();
        $paymentId = $purchase->json('data.payment.id');

        $this->postJson('/api/v1/payments/initiate', ['payment_id' => $paymentId])
            ->assertOk()
            ->assertJsonPath('data.payment.status', 'initiated');

        $this->postJson('/api/v1/payments/'.$paymentId.'/confirm', ['action' => 'confirm'])
            ->assertOk()
            ->assertJsonPath('data.status', 'success');

        $this->assertDatabaseHas('package_purchases', [
            'user_id' => $student->id,
            'package_id' => $package->id,
            'status' => 'active',
        ]);

        $this->postJson('/api/v1/exams/'.$exam->id.'/start')
            ->assertCreated()
            ->assertJsonPath('data.status', 'active');
    }

    public function test_webhook_grants_access_idempotently(): void
    {
        ['student' => $student, 'package' => $package] = $this->preparePaidExam();
        Sanctum::actingAs($student);

        $paymentId = $this->postJson('/api/v1/packages/'.$package->id.'/purchase')
            ->json('data.payment.id');
        $reference = PaymentTransaction::query()->find($paymentId)->reference;

        $secret = config('payments.gateways.manual.webhook_secret');

        $this->postJson('/api/v1/payments/webhook/manual', [
            'reference' => $reference,
            'status' => 'success',
            'secret' => $secret,
        ])->assertOk()->assertJsonPath('data.status', 'success');

        $this->postJson('/api/v1/payments/webhook/manual', [
            'reference' => $reference,
            'status' => 'success',
            'secret' => $secret,
        ])->assertOk()->assertJsonPath('data.status', 'success');

        $this->assertSame(1, PackagePurchase::query()->where('status', 'active')->count());
        $this->assertSame(1, PaymentTransaction::query()->where('status', 'success')->count());
    }

    public function test_client_cannot_fake_success_without_confirm(): void
    {
        ['student' => $student, 'package' => $package] = $this->preparePaidExam();
        Sanctum::actingAs($student);

        $paymentId = $this->postJson('/api/v1/packages/'.$package->id.'/purchase')
            ->json('data.payment.id');

        // Polling status alone must not activate access.
        $this->getJson('/api/v1/payments/'.$paymentId)
            ->assertOk()
            ->assertJsonPath('data.status', 'pending');

        $this->assertSame(0, PackagePurchase::query()->where('status', 'active')->count());
    }

    public function test_packages_list_public_active_only(): void
    {
        $this->preparePaidExam();
        Package::query()->create([
            'name' => 'Draft Pack',
            'slug' => 'draft-pack',
            'price' => 50,
            'status' => 'draft',
            'access_type' => 'exam_bundle',
        ]);

        $this->getJson('/api/v1/packages')
            ->assertOk()
            ->assertJsonPath('data.0.slug', 'paid-access')
            ->assertJsonCount(1, 'data');
    }
}
