<?php

namespace App\Services\Payment;

use App\Models\Exam;
use App\Models\Package;
use App\Models\PackagePurchase;
use App\Models\User;

class PackageAccessService
{
    public function userCanAccessExam(User $user, Exam $exam): bool
    {
        if ($exam->is_free) {
            return true;
        }

        return $this->activePurchasesQuery($user)
            ->where(function ($q) use ($exam) {
                $q->whereHas('package.exams', fn ($e) => $e->where('exams.id', $exam->id));

                if ($exam->syllabus_id) {
                    $q->orWhereHas('package.syllabuses', fn ($s) => $s->where('syllabuses.id', $exam->syllabus_id));
                }
            })
            ->exists();
    }

    public function activePurchaseForPackage(User $user, Package $package): ?PackagePurchase
    {
        return $this->activePurchasesQuery($user)
            ->where('package_id', $package->id)
            ->first();
    }

    /**
     * @return \Illuminate\Database\Eloquent\Builder<PackagePurchase>
     */
    public function activePurchasesQuery(User $user)
    {
        $now = now();

        return PackagePurchase::query()
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->where(function ($q) use ($now) {
                $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now);
            })
            ->where(function ($q) use ($now) {
                $q->whereNull('ends_at')->orWhere('ends_at', '>=', $now);
            });
    }

    /**
     * Expire purchases whose ends_at has passed (lazy cleanup).
     */
    public function expireStalePurchases(User $user): int
    {
        return PackagePurchase::query()
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->whereNotNull('ends_at')
            ->where('ends_at', '<', now())
            ->update(['status' => 'expired']);
    }
}
