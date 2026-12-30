<?php

namespace Tests\Feature;

use App\Models\DailyReport;
use App\Models\Notification;
use App\Models\User;
use App\Services\CountService;
use App\Services\Workday;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminReportTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $medical;

    private User $dental;

    private User $lab;

    private User $inactiveStaff;

    private CountService $counts;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse('2026-03-10 10:00:00', Workday::TIMEZONE));

        $this->admin = User::factory()->admin()->create(['name' => 'Clinic Admin']);
        $this->medical = User::factory()->create([
            'name' => 'Medical Officer One',
            'department' => 'medical',
            'sort_order' => 1,
        ]);
        $this->dental = User::factory()->create([
            'name' => 'Dental Officer One',
            'department' => 'dental',
            'sort_order' => 2,
        ]);
        $this->lab = User::factory()->create([
            'name' => 'Lab Officer One',
            'department' => 'lab',
            'sort_order' => 3,
        ]);
        $this->inactiveStaff = User::factory()->inactive()->create([
            'name' => 'Former Pharmacist',
            'department' => 'pharmacy',
            'sort_order' => 4,
        ]);

        $this->counts = app(CountService::class);
    }

    public function test_dashboard_shows_day_totals_and_staff_cards(): void
    {
        $this->counts->addDelta($this->medical, 3);
        $this->counts->submit($this->medical);
        $this->counts->addDelta($this->dental, 4);

        $response = $this->actingAs($this->admin)->get(route('admin.dashboard'));

        $response->assertOk()
            ->assertSee('Daily report')
            ->assertSee('Medical Officer One')
            ->assertSee('Dental Officer One')
            ->assertDontSee('Former Pharmacist');

        $overview = $response->viewData('overview');

        $this->assertSame(7, $overview['total']);
        $this->assertSame(3, $overview['staffCount']);
        $this->assertSame(1, $overview['counts']['submitted']);
        $this->assertSame(2, $overview['counts']['open']);
        $this->assertSame(['Medical' => 3, 'Dental' => 4, 'Laboratory' => 0], $overview['departments']);
    }

    public function test_dashboard_marks_shown_notifications_as_read(): void
    {
        $secondAdmin = User::factory()->admin()->create();

        $mine = Notification::create([
            'user_id' => $this->admin->id,
            'type' => Notification::TYPE_DAILY_SUBMITTED,
            'title' => 'A count was submitted',
        ]);
        $theirs = Notification::create([
            'user_id' => $secondAdmin->id,
            'type' => Notification::TYPE_DAILY_SUBMITTED,
            'title' => 'Another inbox',
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('A count was submitted')
            ->assertDontSee('Another inbox');

        $this->assertNotNull($mine->fresh()->read_at);
        $this->assertNull($theirs->fresh()->read_at);
    }

    public function test_future_and_invalid_dates_are_rejected(): void
    {
        $this->actingAs($this->admin);

        $this->get(route('admin.dashboard', ['date' => '2026-03-11']))->assertNotFound();
        $this->get(route('admin.dashboard', ['date' => 'not-a-date']))->assertNotFound();
        $this->get(route('admin.reports.daily', ['date' => '2026-03-11']))->assertNotFound();
        $this->get(route('admin.reports.daily', ['date' => '2026-02-30']))->assertNotFound();
    }

    public function test_admin_can_close_an_extended_day(): void
    {
        $this->counts->addDelta($this->medical, 5);
        $this->counts->requestMoreTime($this->medical);

        $this->travelTo(CarbonImmutable::parse('2026-03-10 18:00:00', Workday::TIMEZONE));

        $this->actingAs($this->admin)
            ->post(route('admin.reports.close'), [
                'user_id' => $this->medical->id,
                'date' => '2026-03-10',
                'action' => 'submit',
            ])
            ->assertRedirect()
            ->assertSessionHas('status', "Medical Officer One's day closed at 5 patients.");

        $report = $this->reportFor($this->medical);

        $this->assertSame(DailyReport::STATUS_SUBMITTED, $report->status);
        $this->assertSame(5, $report->total);
        $this->assertSame($this->admin->id, $report->closed_by);
        $this->assertNotNull($report->submitted_at);

        $this->post(route('admin.reports.close'), [
            'user_id' => $this->medical->id,
            'date' => '2026-03-10',
            'action' => 'submit',
        ])->assertSessionHas('error', 'This day is already closed.');
    }

    public function test_admin_cannot_close_an_open_day_while_it_is_in_progress(): void
    {
        $this->counts->addDelta($this->medical, 2);

        $this->actingAs($this->admin)
            ->post(route('admin.reports.close'), [
                'user_id' => $this->medical->id,
                'date' => '2026-03-10',
                'action' => 'submit',
            ])
            ->assertSessionHas('error', 'This day is still in progress. It can be closed after 17:30.');

        $this->assertSame(DailyReport::STATUS_OPEN, $this->reportFor($this->medical)->status);
    }

    public function test_admin_can_mark_a_missing_day_absent(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-03-10 18:00:00', Workday::TIMEZONE));

        $this->actingAs($this->admin)
            ->post(route('admin.reports.close'), [
                'user_id' => $this->lab->id,
                'date' => '2026-03-10',
                'action' => 'absent',
            ])
            ->assertRedirect()
            ->assertSessionHas('status', 'Lab Officer One marked absent for 2026-03-10.');

        $report = $this->reportFor($this->lab);

        $this->assertSame(DailyReport::STATUS_ABSENT, $report->status);
        $this->assertSame(0, $report->total);
        $this->assertSame($this->admin->id, $report->closed_by);
        $this->assertNull($report->submitted_at);
    }

    public function test_admin_cannot_submit_a_day_with_nothing_counted(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-03-10 18:00:00', Workday::TIMEZONE));

        $this->actingAs($this->admin)
            ->post(route('admin.reports.close'), [
                'user_id' => $this->lab->id,
                'date' => '2026-03-10',
                'action' => 'submit',
            ])
            ->assertSessionHas('error', 'Nothing was counted on this day. Mark the staff member absent instead.');

        $this->assertSame(DailyReport::STATUS_NOT_SUBMITTED, $this->reportFor($this->lab)->status);
    }

    public function test_closing_a_non_working_day_is_rejected(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.reports.close'), [
                'user_id' => $this->medical->id,
                'date' => '2026-03-07', // Saturday
                'action' => 'submit',
            ])
            ->assertSessionHas('error', 'That date is not a working day.');
    }

    public function test_workday_close_command_auto_submits_days_with_counts(): void
    {
        $this->counts->addDelta($this->medical, 3);
        $this->counts->addDelta($this->dental, 2);
        $this->counts->requestMoreTime($this->dental);
        // The lab officer did nothing; the inactive pharmacist is ignored.

        $this->travelTo(CarbonImmutable::parse('2026-03-10 18:00:00', Workday::TIMEZONE));

        $this->artisan('workday:close')->assertSuccessful();

        $medicalReport = $this->reportFor($this->medical);
        $this->assertSame(DailyReport::STATUS_SUBMITTED, $medicalReport->status);
        $this->assertSame(3, $medicalReport->total);
        $this->assertNotNull($medicalReport->submitted_at);

        $this->assertSame(DailyReport::STATUS_EXTENDED, $this->reportFor($this->dental)->status);

        $labReport = $this->reportFor($this->lab);
        $this->assertSame(DailyReport::STATUS_NOT_SUBMITTED, $labReport->status);
        $this->assertSame(0, $labReport->total);

        $this->assertFalse(DailyReport::query()->where('user_id', $this->inactiveStaff->id)->exists());

        $this->assertSame(1, Notification::query()
            ->where('user_id', $this->admin->id)
            ->where('type', Notification::TYPE_AUTO_SUBMITTED)
            ->count());

        // Running it again changes nothing and sends no duplicate notifications.
        $this->artisan('workday:close')->assertSuccessful();

        $this->assertSame(1, Notification::query()->where('type', Notification::TYPE_AUTO_SUBMITTED)->count());
        $this->assertSame(1, Notification::query()->where('type', Notification::TYPE_EXTENSION_REQUESTED)->count());

        // 3 rows for today's active staff plus 3 not-submitted rows created for Monday 9 March by catch-up.
        $this->assertSame(6, DailyReport::query()->count());
        $this->assertSame(3, DailyReport::query()->whereDate('work_date', '2026-03-09')->count());
    }

    public function test_workday_close_does_nothing_before_1730(): void
    {
        $this->counts->addDelta($this->medical, 3);

        $this->travelTo(CarbonImmutable::parse('2026-03-10 17:29:00', Workday::TIMEZONE));

        $this->artisan('workday:close')->assertSuccessful();

        $this->assertSame(DailyReport::STATUS_OPEN, $this->reportFor($this->medical)->status);
        $this->assertSame(1, DailyReport::query()->whereDate('work_date', '2026-03-10')->count());
        $this->assertSame(0, Notification::query()->count());

        // Earlier workdays are closed by catch-up, today is not.
        $this->assertSame(3, DailyReport::query()
            ->whereDate('work_date', '2026-03-09')
            ->where('status', DailyReport::STATUS_NOT_SUBMITTED)
            ->count());
    }

    public function test_catch_up_closes_older_open_days(): void
    {
        $report = DailyReport::create([
            'user_id' => $this->medical->id,
            'work_date' => '2026-03-09',
            'total' => 4,
            'status' => DailyReport::STATUS_OPEN,
        ]);
        $report->entries()->create(['delta' => 4, 'created_by' => $this->medical->id]);

        $this->travelTo(CarbonImmutable::parse('2026-03-12 09:00:00', Workday::TIMEZONE));
        $this->counts->catchUp(3);

        $report->refresh();
        $this->assertSame(DailyReport::STATUS_SUBMITTED, $report->status);
        $this->assertSame(4, $report->total);

        $this->assertSame(1, Notification::query()
            ->where('type', Notification::TYPE_AUTO_SUBMITTED)
            ->where('user_id', $this->admin->id)
            ->count());
    }

    public function test_daily_report_page_and_csv_export(): void
    {
        $this->counts->addDelta($this->medical, 3);
        $this->counts->submit($this->medical);

        $page = $this->actingAs($this->admin)->get(route('admin.reports.daily', ['date' => '2026-03-10']));

        $page->assertOk()
            ->assertSee('ECHS Polyclinic — Daily Patient Count Report')
            ->assertSee('Medical Officer One')
            ->assertSee('Total patients treated');

        $this->assertSame(3, $page->viewData('overview')['total']);

        $csv = $this->get(route('admin.reports.daily.csv', ['date' => '2026-03-10']));

        $csv->assertOk()->assertDownload('echs-daily-2026-03-10.csv');

        $content = $csv->streamedContent();
        $this->assertStringContainsString('Medical Officer One', $content);
        $this->assertStringContainsString('Total patients', $content);
        $this->assertStringContainsString('Medical,3', $content);
    }

    private function reportFor(User $user): DailyReport
    {
        return DailyReport::query()
            ->where('user_id', $user->id)
            ->whereDate('work_date', '2026-03-10')
            ->firstOrFail();
    }
}
