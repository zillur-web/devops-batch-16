<?php

namespace App\Services\Analytics;

use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\ExamResult;
use App\Models\Package;
use App\Models\PaymentTransaction;
use App\Models\Question;
use App\Models\Subject;
use App\Models\User;
use App\Models\WrongAnswerPractice;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class DashboardAnalyticsService
{
    /**
     * @return array<string, mixed>
     */
    public function adminOverview(): array
    {
        $stats = [
            'total_students' => User::role('student')->count(),
            'active_students' => User::role('student')->where('status', 'active')->count(),
            'total_questions' => Question::query()->count(),
            'total_exams' => Exam::query()->count(),
            'running_exams' => Exam::query()->where('status', 'published')->count(),
            'completed_exams' => Exam::query()->where('status', 'closed')->count(),
            'total_packages' => Package::query()->count(),
            'total_revenue' => (float) PaymentTransaction::query()->where('status', 'success')->sum('amount'),
            'total_attempts' => ExamAttempt::query()->count(),
            'pass_rate' => $this->passRate(),
        ];

        return [
            'stats' => $stats,
            'charts' => [
                'registrations' => $this->dailyStudentRegistrations(14),
                'participation' => $this->dailyExamParticipation(14),
                'revenue' => $this->dailyRevenue(14),
                'performance' => $this->resultStatusBreakdown(),
                'subjects' => $this->subjectQuestionCounts(),
            ],
            'recent_payments' => PaymentTransaction::query()
                ->with(['user:id,name,email', 'package:id,name'])
                ->latest('id')
                ->limit(8)
                ->get(),
            'recent_attempts' => ExamAttempt::query()
                ->with(['user:id,name,email', 'exam:id,name'])
                ->latest('id')
                ->limit(8)
                ->get(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function studentOverview(User $user): array
    {
        $results = ExamResult::query()->where('user_id', $user->id);
        $attempts = ExamAttempt::query()->where('user_id', $user->id);

        $avg = (clone $results)->avg('percentage');
        $passCount = (clone $results)->where('result_status', 'pass')->count();
        $failCount = (clone $results)->where('result_status', 'fail')->count();
        $totalResults = $passCount + $failCount;

        return [
            'summary' => [
                'attempts' => $attempts->count(),
                'completed' => (clone $attempts)->whereIn('status', ['submitted', 'expired'])->count(),
                'active_attempts' => (clone $attempts)->where('status', 'active')->count(),
                'results' => $totalResults,
                'average_percentage' => $avg !== null ? round((float) $avg, 1) : null,
                'pass_count' => $passCount,
                'fail_count' => $failCount,
                'practice_sessions' => WrongAnswerPractice::query()->where('user_id', $user->id)->count(),
                'practice_correct' => WrongAnswerPractice::query()->where('user_id', $user->id)->where('is_correct', true)->count(),
            ],
            'recent_results' => ExamResult::query()
                ->with(['exam:id,name,slug'])
                ->where('user_id', $user->id)
                ->latest('finalized_at')
                ->limit(5)
                ->get()
                ->map(fn (ExamResult $r) => [
                    'id' => $r->id,
                    'exam_attempt_id' => $r->exam_attempt_id,
                    'exam' => $r->exam ? ['id' => $r->exam->id, 'name' => $r->exam->name] : null,
                    'final_score' => (float) $r->final_score,
                    'percentage' => (float) $r->percentage,
                    'result_status' => $r->result_status,
                    'finalized_at' => $r->finalized_at?->toISOString(),
                ]),
            'performance_trend' => $this->studentPerformanceTrend($user, 10),
        ];
    }

    /**
     * @return list<array{rank: int, name: string, average_percentage: float, exams_taken: int}>
     */
    public function leaderboard(int $limit = 10): array
    {
        return Cache::remember("leaderboard:top:{$limit}", 60, function () use ($limit) {
            $rows = ExamResult::query()
                ->select([
                    'user_id',
                    DB::raw('AVG(percentage) as average_percentage'),
                    DB::raw('COUNT(*) as exams_taken'),
                ])
                ->groupBy('user_id')
                ->orderByDesc('average_percentage')
                ->limit($limit)
                ->get();

            $users = User::query()->whereIn('id', $rows->pluck('user_id'))->get(['id', 'name'])->keyBy('id');

            return $rows->values()->map(function ($row, $index) use ($users) {
                $user = $users->get($row->user_id);

                return [
                    'rank' => $index + 1,
                    'user_id' => (int) $row->user_id,
                    'name' => $user?->name ?? 'Student',
                    'average_percentage' => round((float) $row->average_percentage, 1),
                    'exams_taken' => (int) $row->exams_taken,
                ];
            })->all();
        });
    }

    /**
     * @return array{labels: list<string>, values: list<int>}
     */
    private function dailyStudentRegistrations(int $days): array
    {
        $start = now()->subDays($days - 1)->startOfDay();
        $counts = User::role('student')
            ->where('created_at', '>=', $start)
            ->selectRaw('DATE(created_at) as day, COUNT(*) as total')
            ->groupBy('day')
            ->pluck('total', 'day');

        return $this->fillDailySeries($start, $days, $counts);
    }

    /**
     * @return array{labels: list<string>, values: list<int>}
     */
    private function dailyExamParticipation(int $days): array
    {
        $start = now()->subDays($days - 1)->startOfDay();
        $counts = ExamAttempt::query()
            ->where('started_at', '>=', $start)
            ->selectRaw('DATE(started_at) as day, COUNT(*) as total')
            ->groupBy('day')
            ->pluck('total', 'day');

        return $this->fillDailySeries($start, $days, $counts);
    }

    /**
     * @return array{labels: list<string>, values: list<float>}
     */
    private function dailyRevenue(int $days): array
    {
        $start = now()->subDays($days - 1)->startOfDay();
        $sums = PaymentTransaction::query()
            ->where('status', 'success')
            ->where('paid_at', '>=', $start)
            ->selectRaw('DATE(paid_at) as day, SUM(amount) as total')
            ->groupBy('day')
            ->pluck('total', 'day');

        $labels = [];
        $values = [];
        for ($i = 0; $i < $days; $i++) {
            $day = $start->copy()->addDays($i);
            $key = $day->toDateString();
            $labels[] = $day->format('M j');
            $values[] = round((float) ($sums[$key] ?? 0), 2);
        }

        return compact('labels', 'values');
    }

    /**
     * @return array{labels: list<string>, values: list<int>}
     */
    private function resultStatusBreakdown(): array
    {
        $pass = ExamResult::query()->where('result_status', 'pass')->count();
        $fail = ExamResult::query()->where('result_status', 'fail')->count();

        return [
            'labels' => ['Pass', 'Fail'],
            'values' => [$pass, $fail],
        ];
    }

    /**
     * @return array{labels: list<string>, values: list<int>}
     */
    private function subjectQuestionCounts(): array
    {
        $rows = Question::query()
            ->select('subject_id', DB::raw('COUNT(*) as total'))
            ->whereNotNull('subject_id')
            ->groupBy('subject_id')
            ->orderByDesc('total')
            ->limit(8)
            ->get();

        $subjects = Subject::query()->whereIn('id', $rows->pluck('subject_id'))->pluck('name', 'id');

        return [
            'labels' => $rows->map(fn ($r) => $subjects[$r->subject_id] ?? ('Subject #'.$r->subject_id))->all(),
            'values' => $rows->map(fn ($r) => (int) $r->total)->all(),
        ];
    }

    /**
     * @return list<array{label: string, percentage: float, result_status: string}>
     */
    private function studentPerformanceTrend(User $user, int $limit): array
    {
        return ExamResult::query()
            ->with('exam:id,name')
            ->where('user_id', $user->id)
            ->orderBy('finalized_at')
            ->limit($limit)
            ->get()
            ->map(fn (ExamResult $r) => [
                'label' => $r->exam?->name ?? ('Result #'.$r->id),
                'percentage' => (float) $r->percentage,
                'result_status' => $r->result_status,
            ])
            ->all();
    }

    private function passRate(): ?float
    {
        $total = ExamResult::query()->count();
        if ($total === 0) {
            return null;
        }

        $pass = ExamResult::query()->where('result_status', 'pass')->count();

        return round(($pass / $total) * 100, 1);
    }

    /**
     * @param  \Illuminate\Support\Collection<string, mixed>  $counts
     * @return array{labels: list<string>, values: list<int>}
     */
    private function fillDailySeries(Carbon $start, int $days, $counts): array
    {
        $labels = [];
        $values = [];
        for ($i = 0; $i < $days; $i++) {
            $day = $start->copy()->addDays($i);
            $key = $day->toDateString();
            $labels[] = $day->format('M j');
            $values[] = (int) ($counts[$key] ?? 0);
        }

        return compact('labels', 'values');
    }
}
