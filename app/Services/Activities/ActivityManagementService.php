<?php

declare(strict_types=1);

namespace App\Services\Activities;

use App\Models\Activity;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ActivityManagementService
{
    public function create(array $data, string $startDateTime, int $actorId): Activity
    {
        return DB::transaction(function () use ($data, $startDateTime, $actorId): Activity {
            $activity = new Activity();
            $activity->created_by = $actorId;
            $this->applyDetails($activity, $data, $startDateTime, $actorId);
            if (array_key_exists('activity_email_no', $data)) {
                $activity->email_message_no = $data['activity_email_no'];
            }
            $activity->save();

            return $activity;
        });
    }

    /** @return array{0: Activity, 1: array} */
    public function update(int $id, array $data, string $startDateTime, int $actorId): array
    {
        return DB::transaction(function () use ($id, $data, $startDateTime, $actorId): array {
            $activity = Activity::whereNull('deleted_at')->lockForUpdate()->findOrFail($id);
            $original = $activity->getOriginal();
            $this->applyDetails($activity, $data, $startDateTime, $actorId);
            $activity->save();

            return [$activity, $original];
        });
    }

    private function applyDetails(Activity $activity, array $data, string $startDateTime, int $actorId): void
    {
        $activity->activity_subject = $data['activity_subject'];
        $activity->activity_note = $data['activity_note'] ?? null;
        $activity->assigned_to = $data['activity_user_id'] ?? null;
        $activity->order_id = $data['activity_order_id'] ?? null;
        $activity->contact_id = $data['activity_contact_id'] ?? null;
        $activity->organization_id = $data['activity_organization_id'] ?? null;
        $activity->start_date = $startDateTime;
        $activity->modified_by = $actorId;
        $activity->is_done = ($data['is_done'] ?? null) === 'on' ? 1 : 0;

        if (isset($data['priority'])) {
            $activity->priority = $data['priority'];
        }
    }

    public function updateSelected(array $ids, array $changes, string $field, bool $checkPending = false): ?int
    {
        return DB::transaction(function () use ($ids, $changes, $field, $checkPending): ?int {
            $records = Activity::whereIn('id', $ids)
                ->whereNull('deleted_at')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($records->count() !== count($ids)) {
                throw ValidationException::withMessages([
                    $field => 'One or more selected activities no longer exist.',
                ]);
            }

            $organizationIds = [];
            foreach ($records as $record) {
                foreach ($changes as $column => $value) {
                    $record->{$column} = $value;
                }
                $record->save();
                $organizationIds[] = $record->organization_id;
            }

            $emptyOrganization = null;
            if ($checkPending) {
                foreach (array_unique($organizationIds) as $organizationId) {
                    if ($organizationId !== null && ! Activity::where('organization_id', $organizationId)
                        ->where('is_done', 0)
                        ->where('active', 1)
                        ->whereNull('deleted_at')
                        ->exists()) {
                        $emptyOrganization = (int) $organizationId;
                    }
                }
            }

            return $emptyOrganization;
        });
    }
}
