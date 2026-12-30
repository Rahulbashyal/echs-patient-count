<?php

namespace Tests\Feature;

use App\Models\DailyReport;
use App\Models\Notification;
use App\Models\User;
use App\Models\WeeklyReport;
use App\Services\Workday;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CronTest extends TestCase
{
    use RefreshDatabase;

    public function test_cron_endpoint_requires_a_configured_matching_token(): void
    {
        config(['app.cron_token' => '']);

        $this->getJson('/cron/run')->assertForbidden();
        $this->getJson('/cron/run?token=anything')->assertForbidden();

        config(['app.cron_token' => 'super-secret']);

        $this->getJson('/cron/run')->assertForbidden();
        $this->getJson('/cron/run?token=wrong-token')->assertForbidden();
    }

    public function test_cron_runs_schedule_and_returns_json(): void
    {
        config(['app.cron_token' => 'super-secret']);

        // Wednesday 11 March 2026, 20:10 — the weekly report is due and the day is over.
        $this->travelTo(CarbonImmutable::parse('2026-03-11 20:10:00', Workday::TIMEZONE));

        $admin = User::factory()->admin()->create();
        $staff = User::factory()->create(['department' => 'medical']);

        $report = DailyReport::create([
            'user_id' => $staff->id,
            'work_date' => '2026-03-11',
            'total' => 2,
            'status' => DailyReport::STATUS_OPEN,
        ]);
        $report->entries()->create(['delta' => 2, 'created_by' => $staff->id]);

        $response = $this->getJson('/cron/run?token=super-secret');

        $response->assertOk()->assertJsonPath('ok', true);

        $this->assertSame(DailyReport::STATUS_SUBMITTED, $report->fresh()->status);

        $this->assertSame(1, WeeklyReport::query()->count());
        $weekly = WeeklyReport::query()->firstOrFail();
        $this->assertSame('2026-03-05', $weekly->week_start->toDateString());
        $this->assertSame(2, $weekly->total);

        $this->assertSame(1, Notification::query()
            ->where('user_id', $admin->id)
            ->where('type', Notification::TYPE_AUTO_SUBMITTED)
            ->count());
        $this->assertSame(1, Notification::query()
            ->where('user_id', $admin->id)
            ->where('type', Notification::TYPE_WEEKLY_REPORT)
            ->count());

        // A second ping in the same minute changes nothing.
        $this->getJson('/cron/run?token=super-secret')->assertOk()->assertJsonPath('ok', true);

        $this->assertSame(1, WeeklyReport::query()->count());
        $this->assertSame(1, Notification::query()->where('type', Notification::TYPE_WEEKLY_REPORT)->count());
        $this->assertSame(1, Notification::query()->where('type', Notification::TYPE_AUTO_SUBMITTED)->count());
    }

    public function test_cron_token_is_also_accepted_via_header(): void
    {
        config(['app.cron_token' => 'header-token']);

        $this->travelTo(CarbonImmutable::parse('2026-03-10 10:00:00', Workday::TIMEZONE));

        $this->getJson('/cron/run', ['X-Cron-Token' => 'header-token'])
            ->assertOk()
            ->assertJsonPath('ok', true);

        $this->getJson('/cron/run', ['X-Cron-Token' => 'wrong'])
            ->assertForbidden();
    }
}
