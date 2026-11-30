<?php

namespace Tests\Feature;

use App\Models\User;
use Croustibat\FilamentJobsMonitor\Authorization;
use Croustibat\FilamentJobsMonitor\Models\FailedJob;
use Croustibat\FilamentJobsMonitor\Models\QueueMonitor;
use Croustibat\FilamentJobsMonitor\Resources\QueueMonitorResource;
use Croustibat\FilamentJobsMonitor\Resources\QueueMonitorResource\Pages\ListFailures;
use Croustibat\FilamentJobsMonitor\Resources\QueueMonitorResource\Pages\ListQueueMonitors;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Viewing the queue monitor shows the list of jobs. Changing it, and reading what a job carries,
 * are for super administrators.
 */
class QueueMonitorAccessTest extends TestCase
{
    use RefreshDatabase;

    private const CHANGING_ABILITIES = [
        Authorization::RETRY,
        Authorization::DELETE,
        Authorization::CLEAR_LOGS,
        Authorization::DELETE_PENDING_JOB,
        Authorization::RESOLVE_FAILURE,
    ];

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('dashboard'));
    }

    public function test_a_viewer_sees_the_list_without_the_actions(): void
    {
        $record = $this->failedRun();
        $this->actingAs($this->viewer());

        $this->get('/dashboard/queue-monitors')->assertOk()->assertDontSee('/dashboard/queue-monitors/failures', false);

        foreach (self::CHANGING_ABILITIES as $ability) {
            $this->assertFalse(Authorization::allows($ability), $ability);
        }

        Livewire::test(ListQueueMonitors::class)
            ->assertCanSeeTableRecords([$record])
            ->assertTableActionHidden('retry', $record)
            ->assertTableActionHidden('retry_all_failed')
            ->assertTableActionHidden('clearLogs')
            ->assertTableBulkActionHidden('retry')
            ->assertTableBulkActionHidden('delete');
    }

    public function test_a_viewer_calling_an_action_changes_nothing(): void
    {
        $record = $this->failedRun();
        $this->actingAs($this->viewer());

        Livewire::test(ListQueueMonitors::class)
            ->call('mountAction', 'clearLogs', [], ['table' => true])
            ->call('callMountedAction');

        $this->assertNotNull($record->fresh());
    }

    public function test_a_viewer_cannot_open_the_failures_page(): void
    {
        $this->failedRun();

        $this->actingAs($this->viewer())->get('/dashboard/queue-monitors/failures')->assertForbidden();
    }

    public function test_a_viewer_cannot_read_what_a_job_carries(): void
    {
        $record = $this->failedRun();
        $this->actingAs($this->viewer());

        $this->assertNull(QueueMonitorResource::payloadFor($record));
        $this->assertNull(resolve(FailedJob::class)::query()->where('uuid', $record->job_id)->first()?->payload);
    }

    public function test_a_super_administrator_has_all_of_it(): void
    {
        $record = $this->failedRun();
        $administrator = User::factory()->create();
        $administrator->assignRole('super_admin');
        $this->actingAs($administrator);

        // The page itself is not opened: its table is on the live database but not in the profile's.
        $this->get('/dashboard/queue-monitors')->assertOk()->assertSee('/dashboard/queue-monitors/failures', false);
        $this->assertTrue(ListFailures::canAccess());

        foreach (self::CHANGING_ABILITIES as $ability) {
            $this->assertTrue(Authorization::allows($ability), $ability);
        }

        $this->assertSame('carried', QueueMonitorResource::payloadFor($record)['data']['note'] ?? null);

        Livewire::test(ListQueueMonitors::class)
            ->assertTableActionVisible('retry', $record)
            ->assertTableActionVisible('clearLogs')
            ->call('mountAction', 'clearLogs', [], ['table' => true])
            ->call('callMountedAction');

        $this->assertNull($record->fresh());
    }

    private function viewer(): User
    {
        $viewer = User::factory()->create();
        $this->grantEntitlements($viewer, ['operator.dashboard.access', 'operator.queue_monitors.view']);

        return $viewer;
    }

    private function failedRun(): QueueMonitor
    {
        DB::table('failed_jobs')->insert([
            'uuid' => 'failed-run-1',
            'connection' => 'database',
            'queue' => 'default',
            'payload' => json_encode(['uuid' => 'failed-run-1', 'data' => ['note' => 'carried']]),
            'exception' => 'RuntimeException: failed',
            'failed_at' => now(),
        ]);

        return QueueMonitor::query()->create([
            'job_id' => 'failed-run-1',
            'name' => 'App\\Jobs\\ExampleJob',
            'queue' => 'default',
            'started_at' => now(),
            'finished_at' => now(),
            'failed' => true,
        ]);
    }
}
