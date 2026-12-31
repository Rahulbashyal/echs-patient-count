<?php

namespace Tests\Feature;

use App\Models\CalendarDay;
use App\Models\CountEntry;
use App\Models\DailyReport;
use App\Models\Notification;
use App\Models\User;
use App\Support\DiseaseType;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PanelTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();

        // Tuesday 10 March 2026, 10:00 in Kathmandu — inside working hours.
        $this->travelTo(CarbonImmutable::parse('2026-03-10 10:00:00', 'Asia/Kathmandu'));

        $this->admin = User::factory()->admin()->create();
        $this->staff = User::factory()->create([
            'name' => 'Medical Officer One',
            'username' => 'medical1',
            'department' => 'medical',
        ]);
    }

    public function test_staff_can_increment_decrement_and_correct_the_count(): void
    {
        $this->actingAs($this->staff);

        $this->post(route('panel.entry'), ['action' => 'increment'])->assertRedirect();
        $this->post(route('panel.entry'), ['action' => 'increment'])->assertRedirect();
        $this->assertSame(2, $this->report()->total);

        $this->post(route('panel.entry'), ['action' => 'decrement'])->assertRedirect();
        $this->assertSame(1, $this->report()->total);

        $this->post(route('panel.entry'), ['action' => 'set', 'value' => 15])
            ->assertRedirect()
            ->assertSessionHas('status', 'Count updated to 15.');

        $report = $this->report();
        $this->assertSame(15, $report->total);
        $this->assertSame(4, CountEntry::query()->where('daily_report_id', $report->id)->count());

        $lastEntry = CountEntry::query()->where('daily_report_id', $report->id)->latest('id')->firstOrFail();
        $this->assertSame(14, $lastEntry->delta);
        $this->assertSame('Manual correction', $lastEntry->note);
    }

    public function test_count_cannot_go_below_zero(): void
    {
        $this->actingAs($this->staff);

        $this->post(route('panel.entry'), ['action' => 'increment']);
        $this->post(route('panel.entry'), ['action' => 'decrement']);
        $this->assertSame(0, $this->report()->total);

        $this->post(route('panel.entry'), ['action' => 'decrement'])
            ->assertSessionHas('error', 'The count cannot go below zero.');

        $this->assertSame(0, $this->report()->total);
    }

    public function test_set_total_rejects_negative_values(): void
    {
        $this->actingAs($this->staff)
            ->post(route('panel.entry'), ['action' => 'set', 'value' => -3])
            ->assertSessionHasErrors('value');

        $this->assertSame(0, DailyReport::query()->count());
    }

    public function test_panel_page_renders_for_staff(): void
    {
        $this->actingAs($this->staff)
            ->get(route('panel'))
            ->assertOk()
            ->assertSee('Patients treated today')
            ->assertSee('Medical Officer One')
            ->assertSee("Submit today's count", false);
    }

    public function test_panel_renders_every_disease_option_and_refer_checkbox(): void
    {
        $response = $this->actingAs($this->staff)->get(route('panel'))->assertOk();

        foreach (DiseaseType::OPTIONS as $disease) {
            $response->assertSee($disease);
        }

        $response->assertSee('name="disease"', false)
            ->assertSee('name="referred"', false)
            ->assertSee('counts as a patient too');
        $this->assertCount(21, DiseaseType::OPTIONS);
    }

    public function test_increment_records_disease_and_referred_patient_counts_as_a_patient(): void
    {
        $this->actingAs($this->staff);

        $this->post(route('panel.entry'), [
            'action' => 'increment',
            'disease' => 'DM',
        ])->assertRedirect();

        $this->post(route('panel.entry'), [
            'action' => 'increment',
            'disease' => 'HTN',
            'referred' => '1',
        ])->assertRedirect();

        $this->post(route('panel.entry'), [
            'action' => 'increment',
            'disease' => 'HTN',
            'referred' => 1,
        ])->assertRedirect();

        $report = $this->report();
        $this->assertSame(3, $report->total);

        $entries = CountEntry::query()->where('daily_report_id', $report->id)->orderBy('id')->get();
        $this->assertSame(['DM', 'HTN', 'HTN'], $entries->pluck('disease')->all());
        $this->assertSame([false, true, true], $entries->pluck('is_referred')->all());
    }

    public function test_panel_shows_todays_disease_and_referred_breakdown(): void
    {
        $this->actingAs($this->staff);

        $this->post(route('panel.entry'), ['action' => 'increment', 'disease' => 'DM']);
        $this->post(route('panel.entry'), ['action' => 'increment', 'disease' => 'DM']);
        $this->post(route('panel.entry'), ['action' => 'increment', 'disease' => 'TB', 'referred' => '1']);

        $this->get(route('panel'))
            ->assertOk()
            ->assertSee('Today by disease')
            ->assertSee('DM')
            ->assertSee('TB')
            ->assertSee('1 referred');

        $this->actingAs($this->admin)
            ->get(route('admin.reports.daily', ['date' => '2026-03-10']))
            ->assertOk()
            ->assertSee('By disease')
            ->assertSee('referred (counted as patients)');

        $csv = $this->get(route('admin.reports.daily.csv', ['date' => '2026-03-10']));
        $csv->assertOk()->assertDownload('echs-daily-2026-03-10.csv');
        $content = $csv->streamedContent();
        $this->assertStringContainsString('Disease,Patients', $content);
        $this->assertStringContainsString('DM,2', $content);
        $this->assertStringContainsString('TB,1', $content);
        $this->assertStringContainsString('"Referred (counted as patients)",1', $content);
    }

    public function test_increment_rejects_unknown_disease(): void
    {
        $this->actingAs($this->staff)
            ->post(route('panel.entry'), ['action' => 'increment', 'disease' => 'Not a disease'])
            ->assertSessionHasErrors('disease');

        $this->assertSame(0, DailyReport::query()->count());
    }

    public function test_submitting_locks_the_day_and_notifies_admins(): void
    {
        $this->actingAs($this->staff);

        $this->post(route('panel.entry'), ['action' => 'increment']);
        $this->post(route('panel.entry'), ['action' => 'increment']);
        $this->post(route('panel.entry'), ['action' => 'increment']);

        $this->post(route('panel.submit'))->assertRedirect();

        $report = $this->report();
        $this->assertSame(DailyReport::STATUS_SUBMITTED, $report->status);
        $this->assertSame(3, $report->total);
        $this->assertNotNull($report->submitted_at);

        $this->assertSame(1, Notification::query()
            ->where('user_id', $this->admin->id)
            ->where('type', Notification::TYPE_DAILY_SUBMITTED)
            ->count());

        $this->post(route('panel.entry'), ['action' => 'increment'])
            ->assertSessionHas('error', "Today's count has already been submitted.");

        $this->assertSame(3, $this->report()->total);
    }

    public function test_more_time_keeps_the_day_editable_after_1730(): void
    {
        $this->actingAs($this->staff);

        $this->post(route('panel.entry'), ['action' => 'increment']);
        $this->post(route('panel.entry'), ['action' => 'increment']);
        $this->post(route('panel.extend'))->assertRedirect();

        $report = $this->report();
        $this->assertSame(DailyReport::STATUS_EXTENDED, $report->status);

        $this->assertSame(1, Notification::query()
            ->where('user_id', $this->admin->id)
            ->where('type', Notification::TYPE_EXTENSION_REQUESTED)
            ->count());

        $this->travelTo(CarbonImmutable::parse('2026-03-10 18:00:00', 'Asia/Kathmandu'));

        $this->post(route('panel.entry'), ['action' => 'increment'])->assertSessionHasNoErrors();
        $this->assertSame(3, $this->report()->total);

        $this->post(route('panel.submit'))->assertRedirect();
        $this->assertSame(DailyReport::STATUS_SUBMITTED, $this->report()->status);
        $this->assertSame(3, $this->report()->total);
    }

    public function test_requesting_more_time_twice_is_harmless(): void
    {
        $this->actingAs($this->staff);

        $this->post(route('panel.entry'), ['action' => 'increment']);
        $this->post(route('panel.extend'))->assertRedirect();
        $this->post(route('panel.extend'))->assertRedirect();

        $this->assertSame(1, Notification::query()
            ->where('type', Notification::TYPE_EXTENSION_REQUESTED)
            ->count());
    }

    public function test_open_day_locks_after_1730_without_extension(): void
    {
        $this->actingAs($this->staff);

        $this->post(route('panel.entry'), ['action' => 'increment']);
        $this->post(route('panel.entry'), ['action' => 'increment']);

        $this->travelTo(CarbonImmutable::parse('2026-03-10 17:31:00', 'Asia/Kathmandu'));

        $this->post(route('panel.entry'), ['action' => 'increment'])
            ->assertSessionHas('error', 'The panel is closed outside working hours (08:30–17:30).');

        $this->assertSame(2, $this->report()->total);
        $this->assertSame(DailyReport::STATUS_OPEN, $this->report()->status);
    }

    public function test_panel_does_not_open_before_0830(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-03-10 08:00:00', 'Asia/Kathmandu'));

        $this->actingAs($this->staff)
            ->get(route('panel'))
            ->assertOk()
            ->assertSee('The panel opens at 08:30');

        $this->post(route('panel.entry'), ['action' => 'increment'])
            ->assertSessionHas('error', 'The panel is closed outside working hours (08:30–17:30).');

        $this->assertSame(0, DailyReport::query()->count());
    }

    public function test_weekends_are_closed(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-03-14 10:00:00', 'Asia/Kathmandu')); // Saturday

        $this->actingAs($this->staff)
            ->get(route('panel'))
            ->assertOk()
            ->assertSee('Weekend — the clinic is closed');

        $this->post(route('panel.entry'), ['action' => 'increment'])
            ->assertSessionHas('error', 'Today is not a working day.');

        $this->assertSame(0, DailyReport::query()->count());
    }

    public function test_holidays_are_closed(): void
    {
        CalendarDay::create([
            'date' => '2026-03-10',
            'type' => CalendarDay::TYPE_HOLIDAY,
            'label' => 'Clinic day off',
        ]);

        $this->actingAs($this->staff)
            ->get(route('panel'))
            ->assertOk()
            ->assertSee('Holiday — no counting today.');

        $this->post(route('panel.entry'), ['action' => 'increment'])
            ->assertSessionHas('error', 'Today is not a working day.');

        $this->assertSame(0, DailyReport::query()->count());
    }

    public function test_other_staff_activity_is_isolated(): void
    {
        $other = User::factory()->create(['name' => 'Dental Officer One', 'department' => 'dental']);

        $this->actingAs($this->staff)->post(route('panel.entry'), ['action' => 'increment']);

        $this->actingAs($other)->post(route('panel.entry'), ['action' => 'increment']);
        $this->actingAs($other)->post(route('panel.entry'), ['action' => 'increment']);

        $this->assertSame(1, $this->report()->total);
        $otherReport = DailyReport::query()->where('user_id', $other->id)->firstOrFail();
        $this->assertSame(2, $otherReport->total);
    }

    private function report(): DailyReport
    {
        return DailyReport::query()
            ->where('user_id', $this->staff->id)
            ->whereDate('work_date', '2026-03-10')
            ->firstOrFail();
    }
}
