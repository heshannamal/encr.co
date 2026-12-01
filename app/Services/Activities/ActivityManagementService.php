<?php

declare(strict_types=1);

namespace App\Services\Activities;

use App\Models\Activity;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ActivityManagementService
{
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
