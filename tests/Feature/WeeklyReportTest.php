<?php

namespace Tests\Feature;

use App\Models\DailyReport;
use App\Models\Notification;
use App\Models\User;
use App\Models\WeeklyReport;
use App\Services\WeeklyReportService;
use App\Services\Workday;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WeeklyReportTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $alpha;

    private User $beta;

    private WeeklyReportService $weekly;

    protected function setUp(): void
    {
        parent::setUp();

        // Wednesday 11 March 2026, 10:00 in Kathmandu.
        $this->travelTo(CarbonImmutable::parse('2026-03-11 10:00:00', Workday::TIMEZONE));

        $this->admin = User::factory()->admin()->create(['name' => 'Clinic Admin']);
        $this->alpha = User::factory()->create([
            'name' => 'Doctor Alpha',
            'department' => 'medical',
            'sort_order' => 1,
        ]);
        $this->beta = User::factory()->create([
            'name' => 'Doctor Beta',
            'department' => 'dental',
            'sort_order' => 2,
        ]);

        $this->weekly = app(WeeklyReportService::class);
    }

    public function test_a_week_runs_thursday_through_wednesday(): void
    {
        $cases = [
            '2026-03-11' => ['2026-03-05', '2026-03-11'], // Wednesday
            '2026-03-05' => ['2026-03-05', '2026-03-11'], // Thursday
            '2026-03-08' => ['2026-03-05', '2026-03-11'], // Sunday
            '2026-03-04' => ['2026-02-26', '2026-03-04'], // previous Wednesday
            '2026-03-12' => ['2026-03-12', '2026-03-18'], // next Thursday
        ];

        foreach ($cases as $date => [$expectedStart, $expectedEnd]) {
            [$start, $end] = $this->weekly->weekFor(CarbonImmutable::parse($date, Workday::TIMEZONE));

            $this->assertSame($expectedStart, $start->toDateString(), "start for {$date}");
            $this->assertSame($expectedEnd, $end->toDateString(), "end for {$date}");
        }
    }

    public function test_generate_for_week_aggregates_only_counted_days(): void
    {
        // Inside the week Thu 2026-03-05 .. Wed 2026-03-11.
        $this->makeReport($this->alpha, '2026-03-05', 5, DailyReport::STATUS_SUBMITTED);
        $this->makeReport($this->alpha, '2026-03-06', 0, DailyReport::STATUS_ABSENT);
        $this->makeReport($this->alpha, '2026-03-10', 0, DailyReport::STATUS_NOT_SUBMITTED);
        $this->makeReport($this->alpha, '2026-03-11', 7, DailyReport::STATUS_SUBMITTED);

        $this->makeReport($this->beta, '2026-03-09', 3, DailyReport::STATUS_EXTENDED);
        $this->makeReport($this->beta, '2026-03-06', 4, DailyReport::STATUS_OPEN);
        $this->makeReport($this->beta, '2026-03-10', 1, DailyReport::STATUS_NOT_SUBMITTED);

        // Outside the week — must be ignored.
        $this->makeReport($this->alpha, '2026-03-04', 9, DailyReport::STATUS_SUBMITTED);
        $this->makeReport($this->alpha, '2026-03-12', 9, DailyReport::STATUS_SUBMITTED);

        [$report, $changed] = $this->weekly->generateForWeek(CarbonImmutable::parse('2026-03-11 10:00', Workday::TIMEZONE));

        $this->assertTrue($changed);
        $this->assertSame('2026-03-05', $report->week_start->toDateString());
        $this->assertSame('2026-03-11', $report->week_end->toDateString());
        $this->assertSame(15, $report->total);

        $items = $report->items->keyBy('user_id');

        $this->assertSame(12, $items[$this->alpha->id]->total);
        $this->assertSame(2, $items[$this->alpha->id]->days_counted);
        $this->assertSame('Medical', $items[$this->alpha->id]->department);

        $this->assertSame(3, $items[$this->beta->id]->total);
        $this->assertSame(1, $items[$this->beta->id]->days_counted);
        $this->assertSame('Dental', $items[$this->beta->id]->department);

        $this->assertEquals(['Medical' => 12, 'Dental' => 3], $report->departmentTotals());
    }

    public function test_generating_twice_does_not_duplicate_the_report(): void
    {
        $this->makeReport($this->alpha, '2026-03-10', 6, DailyReport::STATUS_SUBMITTED);

        [$first, $changed] = $this->weekly->generateForWeek(CarbonImmutable::parse('2026-03-11 10:00', Workday::TIMEZONE));
        $this->assertTrue($changed);

        [$second, $changedAgain] = $this->weekly->generateForWeek(CarbonImmutable::parse('2026-03-11 10:00', Workday::TIMEZONE));

        $this->assertFalse($changedAgain);
        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, WeeklyReport::query()->count());
        $this->assertSame(6, $second->total);
    }

    public function test_generate_due_waits_for_wednesday_2000_and_notifies_once(): void
    {
        $this->makeReport($this->alpha, '2026-03-10', 6, DailyReport::STATUS_SUBMITTED);

        $this->travelTo(CarbonImmutable::parse('2026-03-11 19:59:00', Workday::TIMEZONE));
        $this->assertSame([], $this->weekly->generateDue());
        $this->assertSame(0, WeeklyReport::query()->count());

        $this->travelTo(CarbonImmutable::parse('2026-03-11 20:00:00', Workday::TIMEZONE));
        $this->assertSame(['2026-03-05'], $this->weekly->generateDue());

        $this->assertSame(1, WeeklyReport::query()->count());
        $this->assertSame(6, WeeklyReport::query()->firstOrFail()->total);

        $this->assertSame(1, Notification::query()
            ->where('user_id', $this->admin->id)
            ->where('type', Notification::TYPE_WEEKLY_REPORT)
            ->count());

        // A later run in the same week changes nothing and sends nothing.
        $this->travelTo(CarbonImmutable::parse('2026-03-11 20:10:00', Workday::TIMEZONE));
        $this->assertSame([], $this->weekly->generateDue());
        $this->assertSame(1, Notification::query()->where('type', Notification::TYPE_WEEKLY_REPORT)->count());
    }

    public function test_generate_due_skips_empty_weeks(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-03-11 20:00:00', Workday::TIMEZONE));

        $this->assertSame([], $this->weekly->generateDue());
        $this->assertSame(0, WeeklyReport::query()->count());
        $this->assertSame(0, Notification::query()->count());
    }

    public function test_generate_due_only_notifies_active_admins(): void
    {
        $inactiveAdmin = User::factory()->admin()->inactive()->create();
        $this->makeReport($this->alpha, '2026-03-10', 2, DailyReport::STATUS_SUBMITTED);

        $this->travelTo(CarbonImmutable::parse('2026-03-11 20:00:00', Workday::TIMEZONE));
        $this->weekly->generateDue();

        $this->assertSame(1, Notification::query()
            ->where('user_id', $this->admin->id)
            ->where('type', Notification::TYPE_WEEKLY_REPORT)
            ->count());
        $this->assertSame(0, Notification::query()
            ->where('user_id', $inactiveAdmin->id)
            ->count());
    }

    public function test_generate_due_picks_up_a_missed_week(): void
    {
        $this->makeReport($this->alpha, '2026-03-03', 4, DailyReport::STATUS_SUBMITTED);

        // Friday of the following week — Wednesday 20:00 has passed.
        $this->travelTo(CarbonImmutable::parse('2026-03-13 09:00:00', Workday::TIMEZONE));

        $this->assertSame(['2026-02-26'], $this->weekly->generateDue());
        $this->assertSame(4, WeeklyReport::query()->firstOrFail()->total);
    }

    public function test_manual_generate_button_refreshes_the_current_week(): void
    {
        $this->makeReport($this->alpha, '2026-03-10', 2, DailyReport::STATUS_SUBMITTED);

        $this->actingAs($this->admin);

        $response = $this->post(route('admin.reports.weekly.generate'));
        $weekly = WeeklyReport::query()->firstOrFail();

        $response->assertRedirect(route('admin.reports.weekly.show', $weekly));
        $this->assertSame(2, $weekly->total);
        $this->assertSame(0, Notification::query()->where('type', Notification::TYPE_WEEKLY_REPORT)->count());

        DailyReport::query()
            ->where('user_id', $this->alpha->id)
            ->whereDate('work_date', '2026-03-10')
            ->update(['total' => 9]);

        $this->post(route('admin.reports.weekly.generate'))->assertRedirect();

        $this->assertSame(1, WeeklyReport::query()->count());
        $this->assertSame(9, $weekly->fresh()->total);
    }

    public function test_weekly_report_pages_and_csv_export(): void
    {
        $this->makeReport($this->alpha, '2026-03-10', 5, DailyReport::STATUS_SUBMITTED);
        $this->makeReport($this->beta, '2026-03-09', 3, DailyReport::STATUS_EXTENDED);

        $this->weekly->generateForWeek(CarbonImmutable::parse('2026-03-11 10:00', Workday::TIMEZONE));
        $weekly = WeeklyReport::query()->firstOrFail();

        $this->actingAs($this->admin);

        $index = $this->get(route('admin.reports.weekly.index'));
        $index->assertOk()
            ->assertSee('Weekly reports')
            ->assertSee('Thu, 05 Mar 2026');

        $this->assertSame($weekly->id, $index->viewData('currentReport')->id);

        $this->get(route('admin.reports.weekly.show', $weekly))
            ->assertOk()
            ->assertSee('Doctor Alpha')
            ->assertSee('Doctor Beta')
            ->assertSee('Medical')
            ->assertSee('Total patients treated');

        $csv = $this->get(route('admin.reports.weekly.csv', $weekly));

        $csv->assertOk()->assertDownload('echs-weekly-2026-03-05.csv');

        $content = $csv->streamedContent();
        $this->assertStringContainsString('Doctor Alpha', $content);
        $this->assertStringContainsString('Doctor Beta', $content);
        $this->assertStringContainsString('2026-03-05', $content);
    }

    public function test_weekly_generate_command(): void
    {
        $this->makeReport($this->alpha, '2026-03-10', 4, DailyReport::STATUS_SUBMITTED);

        $this->travelTo(CarbonImmutable::parse('2026-03-11 20:00:00', Workday::TIMEZONE));

        $this->artisan('weekly:generate')->assertSuccessful();
        $this->assertSame(1, WeeklyReport::query()->count());
        $this->assertSame(4, WeeklyReport::query()->firstOrFail()->total);

        $this->artisan('weekly:generate')->assertSuccessful();
        $this->assertSame(1, WeeklyReport::query()->count());

        $this->artisan('weekly:generate', ['--week' => '2026-03-11'])->assertSuccessful();
        $this->assertSame(1, WeeklyReport::query()->count());

        $this->artisan('weekly:generate', ['--week' => 'not-a-date'])->assertFailed();
    }

    private function makeReport(User $user, string $date, int $total, string $status): DailyReport
    {
        return DailyReport::create([
            'user_id' => $user->id,
            'work_date' => $date,
            'total' => $total,
            'status' => $status,
        ]);
    }
}
