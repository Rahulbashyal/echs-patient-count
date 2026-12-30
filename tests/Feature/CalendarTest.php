<?php

namespace Tests\Feature;

use App\Models\CalendarDay;
use App\Models\DailyReport;
use App\Models\User;
use App\Models\WeeklyReport;
use App\Services\WeeklyReportService;
use App\Services\Workday;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CalendarTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse('2026-03-10 10:00:00', Workday::TIMEZONE));

        $this->admin = User::factory()->admin()->create();
        $this->staff = User::factory()->create([
            'name' => 'Medical Officer One',
            'department' => 'medical',
        ]);
    }

    public function test_marking_a_holiday_removes_counts_and_refreshes_the_weekly_report(): void
    {
        $report = DailyReport::create([
            'user_id' => $this->staff->id,
            'work_date' => '2026-03-10',
            'total' => 4,
            'status' => DailyReport::STATUS_SUBMITTED,
        ]);

        $weekly = app(WeeklyReportService::class)->generateForWeek(
            CarbonImmutable::parse('2026-03-11 10:00:00', Workday::TIMEZONE),
        )[0];

        $this->assertSame(4, $weekly->total);

        $this->actingAs($this->admin)
            ->post(route('admin.calendar.store'), [
                'date' => '2026-03-10',
                'label' => 'Clinic closure',
            ])
            ->assertRedirect()
            ->assertSessionHas('status', 'Tue, 10 Mar 2026 marked as a holiday. Any counts recorded on that date were removed.');

        $holiday = CalendarDay::query()->firstOrFail();
        $this->assertSame('2026-03-10', $holiday->date->toDateString());
        $this->assertSame('Clinic closure', $holiday->label);

        $this->assertFalse(DailyReport::query()->where('id', $report->id)->exists());

        $weekly->refresh();
        $weekly->load('items');
        $this->assertSame(0, $weekly->total);
        $this->assertSame(0, $weekly->items->firstOrFail()->total);
        $this->assertSame(0, $weekly->items->firstOrFail()->days_counted);

        $this->assertFalse(Workday::isWorkday(CarbonImmutable::parse('2026-03-10', Workday::TIMEZONE)));
    }

    public function test_a_holiday_cannot_be_added_twice(): void
    {
        CalendarDay::create([
            'date' => '2026-03-10',
            'type' => CalendarDay::TYPE_HOLIDAY,
        ]);

        $this->actingAs($this->admin)
            ->post(route('admin.calendar.store'), ['date' => '2026-03-10'])
            ->assertSessionHasErrors('date');

        $this->assertSame(1, CalendarDay::query()->count());
    }

    public function test_holiday_date_must_be_a_valid_date(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.calendar.store'), ['date' => 'not-a-date'])
            ->assertSessionHasErrors('date');

        $this->assertSame(0, CalendarDay::query()->count());
    }

    public function test_admin_can_remove_a_holiday(): void
    {
        $holiday = CalendarDay::create([
            'date' => '2026-03-20',
            'type' => CalendarDay::TYPE_HOLIDAY,
            'label' => 'Dashain',
        ]);

        $this->actingAs($this->admin)
            ->delete(route('admin.calendar.destroy', $holiday))
            ->assertRedirect()
            ->assertSessionHas('status', 'Holiday removed for Fri, 20 Mar 2026.');

        $this->assertSame(0, CalendarDay::query()->count());
    }

    public function test_calendar_page_lists_holidays(): void
    {
        CalendarDay::create([
            'date' => '2026-03-20',
            'type' => CalendarDay::TYPE_HOLIDAY,
            'label' => 'Dashain',
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.calendar.index'))
            ->assertOk()
            ->assertSee('Mark as holiday')
            ->assertSee('Dashain')
            ->assertSee('Fri, 20 Mar 2026')
            ->assertSee('Upcoming');
    }
}
