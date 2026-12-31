<?php

namespace App\Http\Controllers;

use App\Models\DailyReport;
use App\Services\CountService;
use App\Services\Workday;
use App\Support\DiseaseType;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PanelController extends Controller
{
    public function __construct(private CountService $counts) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $now = Workday::now();
        $today = $now->startOfDay();

        $isWeekend = Workday::isWeekend($today);
        $isHoliday = ! $isWeekend && Workday::isHoliday($today);
        $override = Workday::isWorkday($today) ? Workday::override($today) : null;

        $phase = match (true) {
            $isWeekend => 'weekend',
            $isHoliday => 'holiday',
            $override !== null && ! $override->is_open => 'switched_off',
            $override !== null && $override->is_open => 'open',
            $now->lessThan(Workday::opensAt($today)) => 'before_open',
            $now->greaterThanOrEqualTo(Workday::closesAt($today)) => 'after_close',
            default => 'open',
        };

        $report = Workday::isWorkday($today)
            ? $this->counts->ensureReport($user, $today)
            : null;

        $canEdit = $report !== null && $this->counts->editable($report, $now);

        $history = DailyReport::query()
            ->where('user_id', $user->id)
            ->orderByDesc('work_date')
            ->limit(14)
            ->get();

        return view('panel.index', [
            'user' => $user,
            'today' => $today,
            'phase' => $phase,
            'report' => $report,
            'canEdit' => $canEdit,
            'manualOpen' => $override !== null && $override->is_open,
            'history' => $history,
            'breakdown' => $this->counts->diseaseBreakdown($today, $user),
        ]);
    }

    public function entry(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'action' => ['required', 'in:increment,decrement,set'],
            'value' => ['nullable', 'integer', 'min:0', 'max:100000', 'required_if:action,set'],
            'disease' => ['nullable', 'string', Rule::in(DiseaseType::OPTIONS)],
            'referred' => ['nullable', 'boolean'],
        ]);

        $user = $request->user();

        try {
            match ($validated['action']) {
                'increment' => $this->counts->addDelta(
                    $user,
                    1,
                    null,
                    $user,
                    $validated['disease'] ?? null,
                    (bool) ($validated['referred'] ?? false),
                ),
                'decrement' => $this->counts->addDelta($user, -1, null, $user),
                'set' => $this->counts->setTotal($user, (int) $validated['value'], null, $user),
            };
        } catch (DomainException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        if ($validated['action'] === 'set') {
            return back()->with('status', 'Count updated to '.(int) $validated['value'].'.');
        }

        return back();
    }

    public function submit(Request $request): RedirectResponse
    {
        $user = $request->user();

        try {
            $report = $this->counts->submit($user, null);
        } catch (DomainException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('status', "Today's count submitted — {$report->total} patients. You're done for the day.");
    }

    public function extend(Request $request): RedirectResponse
    {
        try {
            $this->counts->requestMoreTime($request->user());
        } catch (DomainException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('status', 'The day is kept open. Keep counting, and the admin will close it when you are finished.');
    }
}
