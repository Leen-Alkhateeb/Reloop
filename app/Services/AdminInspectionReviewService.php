<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class AdminInspectionReviewService
{
    public function review(User $admin, Submission $submission, array $data): Submission
    {
        return DB::transaction(function () use ($admin, $submission, $data): Submission {
            $lockedSubmission = Submission::query()
                ->whereKey($submission->getKey())
                ->with(['user', 'category'])
                ->lockForUpdate()
                ->firstOrFail();
            $alreadyAwarded = (int) $lockedSubmission->points_awarded > 0;

            abort_if(
                $alreadyAwarded && $data['status'] !== 'approved',
                422,
                __('admin.completed_inspection_locked')
            );

            $lockedSubmission->update([
                'status' => $alreadyAwarded ? 'completed' : $data['status'],
                'brand' => $data['brand'] ?? $lockedSubmission->brand,
                'model' => $data['model'] ?? $lockedSubmission->model,
                'device_type' => $data['device_type'] ?? $lockedSubmission->device_type,
                'condition' => $data['condition'],
                'estimated_value' => $data['estimated_value'] ?? null,
                'rejection_reason' => $data['status'] === 'rejected'
                    ? ($data['notes'] ?? 'Rejected by administrator')
                    : null,
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
            ]);

            if ($data['status'] === 'approved' && ! $alreadyAwarded) {
                $points = (int) ($lockedSubmission->category?->base_points ?? 0);

                if ($points > 0) {
                    $profile = $lockedSubmission->user->profile()->lockForUpdate()->firstOrFail();
                    $profile->increment('points_balance', $points);
                    $profile->increment('lifetime_points', $points);
                    $profile->refreshLevel();

                    $lockedSubmission->pointTransactions()->create([
                        'user_id' => $lockedSubmission->user_id,
                        'type' => 'earned',
                        'points' => $points,
                        'balance_after' => $profile->fresh()->points_balance,
                        'description' => 'Approved RELOOP inspection',
                    ]);
                    $lockedSubmission->update([
                        'points_awarded' => $points,
                        'status' => 'completed',
                    ]);
                }
            }

            AuditLog::create([
                'actor_id' => $admin->id,
                'action' => 'inspection.reviewed',
                'subject_type' => $lockedSubmission::class,
                'subject_id' => $lockedSubmission->id,
                'changes' => $data,
                'ip_address' => request()->ip(),
            ]);

            return $lockedSubmission->fresh(['user:id,name', 'category:id,name_en,name_ar', 'aiAnalysis']);
        });
    }
}
