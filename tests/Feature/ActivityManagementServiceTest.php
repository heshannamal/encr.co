<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Activity;
use App\Services\Activities\ActivityManagementService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Tests\TestCase;

final class ActivityManagementServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        self::assertSame('testing', app()->environment());
        self::assertSame('sqlite', config('database.default'));
        self::assertSame(':memory:', DB::connection()->getDatabaseName());

        config(['audit.enabled' => false]);
        Schema::create('activities', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('activity_subject')->nullable();
            $table->integer('organization_id')->nullable();
            $table->integer('priority')->default(0);
            $table->integer('is_done')->default(0);
            $table->integer('active')->default(1);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    private function insertActivity(int $id, array $attributes = []): void
    {
        DB::table('activities')->insert(array_merge([
            'id' => $id,
            'organization_id' => 12,
            'activity_subject' => 'Original',
        ], $attributes));
    }

    private function service(): ActivityManagementService
    {
        return app(ActivityManagementService::class);
    }

    public function test_completion_reports_organization_only_after_last_pending_activity(): void
    {
        $this->insertActivity(1);
        $this->insertActivity(2);

        self::assertNull($this->service()->updateSelected([1], ['is_done' => 1], 'selection', true));
        self::assertSame(12, $this->service()->updateSelected([2], ['is_done' => 1], 'selection', true));
        $this->assertDatabaseHas('activities', ['id' => 1, 'is_done' => 1]);
        $this->assertDatabaseHas('activities', ['id' => 2, 'is_done' => 1]);
    }

    public function test_bulk_edit_and_status_based_deletion_preserve_records(): void
    {
        $this->insertActivity(1);
        $this->insertActivity(2);
        $this->service()->updateSelected([1, 2], ['activity_subject' => 'Updated', 'priority' => 3], 'selection');
        $this->service()->updateSelected([1], ['active' => 3], 'selection', true);

        $this->assertDatabaseHas('activities', ['id' => 1, 'active' => 3, 'activity_subject' => 'Updated', 'priority' => 3]);
        $this->assertDatabaseHas('activities', ['id' => 2, 'active' => 1, 'activity_subject' => 'Updated', 'priority' => 3]);
        $this->assertDatabaseCount('activities', 2);
    }

    public function test_missing_or_deleted_selection_is_rejected_without_partial_updates(): void
    {
        $this->insertActivity(1);
        $this->insertActivity(2, ['deleted_at' => '2026-01-01 00:00:00']);

        foreach ([99, 2] as $invalidId) {
            try {
                $this->service()->updateSelected([1, $invalidId], ['is_done' => 1], 'selection');
                self::fail('Expected validation failure.');
            } catch (ValidationException $exception) {
                self::assertArrayHasKey('selection', $exception->errors());
            }
            $this->assertDatabaseHas('activities', ['id' => 1, 'is_done' => 0]);
        }
    }

    public function test_exception_during_second_save_rolls_back_first_save(): void
    {
        $this->insertActivity(1);
        $this->insertActivity(2);
        Activity::saving(static function (Activity $activity): void {
            if ((int) $activity->getKey() === 2) {
                throw new RuntimeException('Simulated save failure');
            }
        });

        try {
            $this->service()->updateSelected([1, 2], ['is_done' => 1], 'selection');
            self::fail('Expected save failure.');
        } catch (RuntimeException $exception) {
            self::assertSame('Simulated save failure', $exception->getMessage());
        }

        $this->assertDatabaseHas('activities', ['id' => 1, 'is_done' => 0]);
        $this->assertDatabaseHas('activities', ['id' => 2, 'is_done' => 0]);
    }
}
