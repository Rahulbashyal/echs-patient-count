<?php

namespace Tests\Feature;

use App\Models\CalendarDay;
use App\Models\CounterSwitch;
use App\Models\DailyReport;
use App\Models\User;
use App\Services\CountService;
use App\Services\Workday;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CounterSwitchTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $staff;

    private User $staffB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse('2026-03-10 10:00:00', Workday::TIMEZONE));

        $this->admin = User::factory()->admin()->create();
        $this->staff = User::factory()->create([
            'name' => 'Medical Officer One',
            'username' => 'medical1',
            'department' => 'medical',
        ]);
        $this->staffB = User::factory()->create([
            'name' => 'Medical Officer Two',
            'username' => 'medical2',
            'department' => 'medical',
        ]);
    }

    public function test_admin_can_turn_the_counter_on_before_opening_time_and_staff_can_count(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-03-10 07:00:00', Workday::TIMEZONE));

        $this->actingAs($this->staff)->get(route('panel'))
            ->assertOk()
            ->assertSee('The panel opens at 08:30')
            ->assertDontSee('Add patient');

        $this->actingAs($this->admin)->post(route('admin.counter.on'))
            ->assertRedirect()
            ->assertSessionHas('status', 'Counter turned on — staff can count now.');

        $switch = CounterSwitch::query()->whereDate('work_date', '2026-03-10')->firstOrFail();
        $this->assertTrue($switch->is_open);
        $this->assertSame($this->admin->id, $switch->set_by);

        $this->actingAs($this->staff)->get(route('panel'))
            ->assertOk()
            ->assertSee('Add patient')
            ->assertSee('The admin has the counter open.');

        $this->actingAs($this->staff)->post(route('panel.entry'), ['action' => 'increment'])->assertRedirect();

        $report = DailyReport::query()->where('user_id', $this->staff->id)->firstOrFail();
        $this->assertSame(1, $report->total);
        $this->assertSame(DailyReport::STATUS_OPEN, $report->status);

        $this->actingAs($this->admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Turn counter off')
            ->assertSee('You turned the counter on');
    }

    public function test_admin_can_turn_the_counter_off_during_the_day_and_the_day_closes(): void
    {
        $staffC = User::factory()->create([
            'name' => 'Medical Officer Three',
            'username' => 'medical3',
            'department' => 'medical',
        ]);

        $this->actingAs($this->staff)->post(route('panel.entry'), ['action' => 'increment']);
        $this->actingAs($this->staff)->post(route('panel.entry'), ['action' => 'increment']);

        $this->actingAs($this->staffB)->post(route('panel.entry'), ['action' => 'increment']);
        $this->actingAs($this->staffB)->post(route('panel.extend'))->assertRedirect();

        $this->actingAs($this->admin)->post(route('admin.counter.off'))
            ->assertRedirect()
            ->assertSessionHas('status', 'Counter turned off — day closed. 2 submitted, 1 not submitted.');

        $switch = CounterSwitch::query()->whereDate('work_date', '2026-03-10')->firstOrFail();
        $this->assertFalse($switch->is_open);

        $reportA = DailyReport::query()->where('user_id', $this->staff->id)->firstOrFail();
        $reportB = DailyReport::query()->where('user_id', $this->staffB->id)->firstOrFail();
        $reportC = DailyReport::query()->where('user_id', $staffC->id)->firstOrFail();

        $this->assertSame(DailyReport::STATUS_SUBMITTED, $reportA->status);
        $this->assertSame(2, $reportA->total);
        $this->assertSame($this->admin->id, $reportA->closed_by);
        $this->assertSame(DailyReport::STATUS_SUBMITTED, $reportB->status);
        $this->assertSame(1, $reportB->total);
        $this->assertSame(DailyReport::STATUS_NOT_SUBMITTED, $reportC->status);
        $this->assertSame(0, $reportC->total);

        $this->actingAs($this->staff)->post(route('panel.entry'), ['action' => 'increment'])
            ->assertRedirect()
            ->assertSessionHas('error', 'The admin has switched the counter off.');
        $this->assertSame(2, $reportA->fresh()->total);

        $this->actingAs($staffC)->get(route('panel'))
            ->assertOk()
            ->assertSee('The admin switched the counter off. Your day is closed.')
            ->assertDontSee('Add patient');

        $this->actingAs($this->admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Turn counter on')
            ->assertSee('You turned the counter off');
    }

    public function test_turning_the_counter_back_on_reopens_only_not_submitted_days(): void
    {
        $staffC = User::factory()->create(['name' => 'Medical Officer Three', 'username' => 'medical3']);

        $this->actingAs($this->staff)->post(route('panel.entry'), ['action' => 'increment']);
        $this->actingAs($this->admin)->post(route('admin.counter.off'));

        $this->actingAs($this->admin)->post(route('admin.counter.on'))
            ->assertRedirect()
            ->assertSessionHas('status', 'Counter turned on — staff can count now.');

        $this->assertSame(DailyReport::STATUS_SUBMITTED, DailyReport::query()->where('user_id', $this->staff->id)->value('status'));
        $this->assertSame(DailyReport::STATUS_OPEN, DailyReport::query()->where('user_id', $staffC->id)->value('status'));

        $this->actingAs($staffC)->post(route('panel.entry'), ['action' => 'increment'])->assertRedirect();
        $this->assertSame(1, DailyReport::query()->where('user_id', $staffC->id)->firstOrFail()->total);

        $this->actingAs($this->staff)->post(route('panel.entry'), ['action' => 'increment'])
            ->assertRedirect()
            ->assertSessionHas('error', "Today's count has already been submitted.");
    }

    public function test_turning_the_counter_off_before_opening_closes_the_day(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-03-10 07:00:00', Workday::TIMEZONE));

        $this->actingAs($this->admin)->post(route('admin.counter.off'))
            ->assertRedirect()
            ->assertSessionHas('status', 'Counter turned off — day closed. 0 submitted, 2 not submitted.');

        $this->assertSame(
            DailyReport::STATUS_NOT_SUBMITTED,
            DailyReport::query()->where('user_id', $this->staff->id)->value('status'),
        );

        $this->actingAs($this->staff)->get(route('panel'))
            ->assertOk()
            ->assertSee('The admin switched the counter off. Your day is closed.')
            ->assertDontSee('Add patient');

        $this->actingAs($this->staff)->post(route('panel.entry'), ['action' => 'increment'])
            ->assertRedirect()
            ->assertSessionHas('error', 'The admin has switched the counter off.');
    }

    public function test_counter_on_after_auto_close_reopens_staff_and_blocks_the_1730_auto_close(): void
    {
        $this->actingAs($this->staff)->post(route('panel.entry'), ['action' => 'increment']);

        $this->travelTo(CarbonImmutable::parse('2026-03-10 18:00:00', Workday::TIMEZONE));
        app(CountService::class)->autoCloseDay(Workday::today());

        $this->assertSame(DailyReport::STATUS_SUBMITTED, DailyReport::query()->where('user_id', $this->staff->id)->value('status'));
        $this->assertSame(DailyReport::STATUS_NOT_SUBMITTED, DailyReport::query()->where('user_id', $this->staffB->id)->value('status'));

        $this->actingAs($this->admin)->post(route('admin.counter.on'))->assertRedirect();

        $this->assertSame(DailyReport::STATUS_OPEN, DailyReport::query()->where('user_id', $this->staffB->id)->value('status'));
        $this->assertSame(DailyReport::STATUS_SUBMITTED, DailyReport::query()->where('user_id', $this->staff->id)->value('status'));

        $this->actingAs($this->staffB)->post(route('panel.entry'), ['action' => 'increment'])->assertRedirect();
        $this->assertSame(1, DailyReport::query()->where('user_id', $this->staffB->id)->firstOrFail()->total);

        $this->travelTo(CarbonImmutable::parse('2026-03-10 19:00:00', Workday::TIMEZONE));
        $skipped = app(CountService::class)->autoCloseDay(Workday::today());
        $this->assertTrue($skipped['skipped'] ?? false);
        $this->assertSame(DailyReport::STATUS_OPEN, DailyReport::query()->where('user_id', $this->staffB->id)->value('status'));

        $this->travelTo(CarbonImmutable::parse('2026-03-11 09:00:00', Workday::TIMEZONE));
        app(CountService::class)->catchUp(3);

        $this->assertSame(
            DailyReport::STATUS_SUBMITTED,
            DailyReport::query()->where('user_id', $this->staffB->id)->whereDate('work_date', '2026-03-10')->value('status'),
        );
        $this->assertNotNull(
            DailyReport::query()->where('user_id', $this->staffB->id)->whereDate('work_date', '2026-03-10')->firstOrFail()->submitted_at,
        );
    }

    public function test_the_counter_cannot_be_switched_on_a_weekend_or_holiday(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-03-14 10:00:00', Workday::TIMEZONE));

        $this->actingAs($this->admin)->post(route('admin.counter.on'))
            ->assertRedirect()
            ->assertSessionHas('error', 'The counter cannot be switched during the weekend.');
        $this->actingAs($this->admin)->post(route('admin.counter.off'))
            ->assertRedirect()
            ->assertSessionHas('error', 'The counter cannot be switched during the weekend.');
        $this->assertDatabaseCount('counter_switches', 0);

        $this->travelTo(CarbonImmutable::parse('2026-03-10 10:00:00', Workday::TIMEZONE));
        CalendarDay::create(['date' => '2026-03-10', 'type' => CalendarDay::TYPE_HOLIDAY, 'label' => 'Local holiday']);

        $this->actingAs($this->admin)->post(route('admin.counter.on'))
            ->assertRedirect()
            ->assertSessionHas('error', 'The counter cannot be switched during a holiday.');
        $this->assertDatabaseCount('counter_switches', 0);
    }

    public function test_only_admins_can_switch_the_counter(): void
    {
        $this->actingAs($this->staff)->post(route('admin.counter.on'))->assertRedirect(route('panel'));
        $this->actingAs($this->staff)->post(route('admin.counter.off'))->assertRedirect(route('panel'));
        $this->assertDatabaseCount('counter_switches', 0);

        auth()->logout();
        $this->post(route('admin.counter.on'))->assertRedirect(route('login'));
    }

    public function test_dashboard_shows_the_counter_switch_only_for_today(): void
    {
        $this->actingAs($this->admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Counter')
            ->assertSee('Turn counter off')
            ->assertSee('Open on the 08:30–17:30 schedule');

        $this->actingAs($this->admin)->post(route('admin.counter.off'));

        $this->actingAs($this->admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Turn counter on')
            ->assertSee('You turned the counter off');

        $this->actingAs($this->admin)->get(route('admin.dashboard', ['date' => '2026-03-09']))
            ->assertOk()
            ->assertDontSee('Turn counter');
    }
}
