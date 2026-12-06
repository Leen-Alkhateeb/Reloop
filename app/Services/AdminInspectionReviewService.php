<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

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
            abort_unless($lockedSubmission->aiAnalyses()->exists(), 422, __('admin.inspection_requires_device_verification'));
            $alreadyAwarded = (int) $lockedSubmission->points_awarded > 0;
            $deadlineWasMissing = $lockedSubmission->dropoff_deadline === null;
            $deadlineExpired = $lockedSubmission->dropoff_deadline !== null
                && now()->greaterThan($lockedSubmission->dropoff_deadline);
            $shouldNotifyUser = ! $alreadyAwarded && $data['status'] === 'approved';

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
                'estimated_value' => filled($data['estimated_value'] ?? null)
                    ? $data['estimated_value']
                    : $lockedSubmission->estimated_value,
                'rejection_reason' => $data['status'] === 'rejected'
                    ? ($data['notes'] ?? 'Rejected by administrator')
                    : null,
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
                'dropoff_deadline' => $alreadyAwarded
                    ? $lockedSubmission->dropoff_deadline
                    : ($data['status'] === 'approved'
                        ? ($deadlineExpired || $lockedSubmission->dropoff_deadline === null
                            ? now()->addDays(2)
                            : $lockedSubmission->dropoff_deadline)
                        : null),
            ]);

            AuditLog::create([
                'actor_id' => $admin->id,
                'action' => 'inspection.reviewed',
                'subject_type' => $lockedSubmission::class,
                'subject_id' => $lockedSubmission->id,
                'changes' => $data,
                'ip_address' => request()->ip(),
            ]);

            if ($shouldNotifyUser) {
                $locale = in_array($lockedSubmission->user->profile?->locale, ['ar', 'en'], true)
                    ? $lockedSubmission->user->profile->locale
                    : 'en';
                $deadlineIso = $lockedSubmission->dropoff_deadline?->toIso8601String();
                $analysis = $lockedSubmission->aiAnalysis;
                $deviceLabel = trim(implode(' ', array_filter([
                    $lockedSubmission->brand,
                    $lockedSubmission->model,
                ]))) ?: ($analysis?->detected_item ?: ($lockedSubmission->device_type ?: $lockedSubmission->title));
                $hub = $lockedSubmission->collectionPoint;
                $notificationData = [
                    'title' => __('ui.inspection_approved_notification_title', [], $locale),
                    'sender' => __('ui.inspection_notification_sender', [], $locale),
                    'reviewer' => $admin->name,
                    'body' => __('ui.inspection_approved_notification_body', [
                        'deadline' => $lockedSubmission->dropoff_deadline?->locale($locale)->translatedFormat('j M Y, H:i'),
                        'request' => $lockedSubmission->id,
                    ], $locale),
                    'inspection' => [
                        'request_id' => $lockedSubmission->id,
                        'device' => $deviceLabel,
                        'condition' => $analysis
                            ? __('ui.inspection_condition_'.$analysis->detected_condition, [], $locale)
                            : __('ui.inspection_condition_'.$lockedSubmission->condition, [], $locale),
                        'estimated_value' => $lockedSubmission->estimated_value !== null
                            ? number_format((float) $lockedSubmission->estimated_value, 2).' '.__('ui.jod', [], $locale)
                            : __('ui.pending_review', [], $locale),
                        'reviewed_at' => $lockedSubmission->reviewed_at?->locale($locale)->translatedFormat('j M Y, H:i'),
                        'dropoff_deadline' => $lockedSubmission->dropoff_deadline?->locale($locale)->translatedFormat('j M Y, H:i'),
                        'dropoff_location' => $hub
                            ? trim($hub->name.' · '.$hub->city.' · '.$hub->address)
                            : __('ui.inspection_choose_nearest_hub', [], $locale),
                    ],
                    'url' => route('user.inspections.show', $lockedSubmission),
                    'inspection_id' => $lockedSubmission->id,
                    'dropoff_deadline' => $deadlineIso,
                ];
                $existingNotification = $lockedSubmission->user->notifications()
                    ->where('type', 'inspection_reviewed')
                    ->where('data->inspection_id', $lockedSubmission->id)
                    ->where('data->dropoff_deadline', $deadlineIso)
                    ->latest()
                    ->first();

                if ($existingNotification) {
                    $existingNotification->forceFill(['data' => $notificationData, 'read_at' => null])->save();
                } else {
                    $lockedSubmission->user->notifications()->create([
                        'id' => (string) Str::uuid(),
                        'type' => 'inspection_reviewed',
                        'data' => $notificationData,
                    ]);
                }
            }

            return $lockedSubmission->fresh(['user:id,name', 'category:id,name_en,name_ar', 'aiAnalysis']);
        });
    }

    public function confirmDropOffVisit(User $admin, Submission $submission): Submission
    {
        return DB::transaction(function () use ($admin, $submission): Submission {
            $lockedSubmission = Submission::query()
                ->whereKey($submission->getKey())
                ->with('user')
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless($lockedSubmission->aiAnalyses()->exists(), 422, __('admin.inspection_requires_device_verification'));
            abort_unless($lockedSubmission->status === 'approved' || (int) $lockedSubmission->points_awarded >= 100, 422, __('admin.inspection_visit_requires_approval'));

            abort_if(
                (int) $lockedSubmission->points_awarded < 100
                    && $lockedSubmission->dropoff_deadline !== null
                    && now()->greaterThan($lockedSubmission->dropoff_deadline),
                422,
                __('admin.inspection_dropoff_deadline_passed')
            );

            if ((int) $lockedSubmission->points_awarded >= 100) {
                return $lockedSubmission->fresh(['user:id,name', 'category:id,name_en,name_ar', 'aiAnalysis']);
            }

            if ((int) $lockedSubmission->points_awarded < 100) {
                $profile = $lockedSubmission->user->profile()->lockForUpdate()->firstOrFail();
                $profile->increment('points_balance', 100);
                $profile->increment('lifetime_points', 100);
                $profile->refreshLevel();

                $lockedSubmission->pointTransactions()->create([
                    'user_id' => $lockedSubmission->user_id,
                    'type' => 'earned',
                    'points' => 100,
                    'balance_after' => $profile->fresh()->points_balance,
                    'description' => 'Eco points for verified device drop-off',
                ]);
                $lockedSubmission->update([
                    'status' => 'completed',
                    'points_awarded' => 100,
                    'received_at' => now(),
                ]);

                $locale = in_array($lockedSubmission->user->profile?->locale, ['ar', 'en'], true)
                    ? $lockedSubmission->user->profile->locale
                    : 'en';
                $lockedSubmission->user->notifications()->create([
                    'id' => (string) Str::uuid(),
                    'type' => 'inspection_dropoff_completed',
                    'data' => [
                        'title' => __('ui.inspection_visit_notification_title', [], $locale),
                        'body' => __('ui.inspection_visit_notification_body', [
                            'discounts' => $profile->availableDeviceDiscountCount(),
                        ], $locale),
                        'url' => route('user.inspections.show', $lockedSubmission),
                        'inspection_id' => $lockedSubmission->id,
                        'points' => 100,
                        'available_device_discounts' => $profile->availableDeviceDiscountCount(),
                    ],
                ]);
            }

            AuditLog::create([
                'actor_id' => $admin->id,
                'action' => 'inspection.dropoff.confirmed',
                'subject_type' => $lockedSubmission::class,
                'subject_id' => $lockedSubmission->id,
                'changes' => ['status' => 'completed', 'points_awarded' => 100],
                'ip_address' => request()->ip(),
            ]);

            return $lockedSubmission->fresh(['user:id,name', 'category:id,name_en,name_ar', 'aiAnalysis']);
        });
    }
}
