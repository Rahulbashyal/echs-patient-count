<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CalendarDay;
use App\Services\CountService;
use App\Services\Workday;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CalendarController extends Controller
{
    public function __construct(private CountService $counts) {}

    public function index(): View
    {
        $holidays = CalendarDay::query()
            ->orderByDesc('date')
            ->limit(100)
            ->get();

        return view('admin.calendar.index', [
            'holidays' => $holidays,
            'today' => Workday::today(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'date' => ['required', 'date_format:Y-m-d', 'unique:calendar_days,date'],
            'label' => ['nullable', 'string', 'max:120'],
        ]);

        $date = Workday::parseDate($validated['date']);

        if ($date === null) {
            return back()->withInput()->with('error', 'Invalid date.');
        }

        CalendarDay::create([
            'date' => $date->toDateString(),
            'type' => CalendarDay::TYPE_HOLIDAY,
            'label' => $validated['label'] ?? null,
        ]);

        $this->counts->applyHoliday($date);

        return back()->with('status', "{$date->format('D, d M Y')} marked as a holiday. Any counts recorded on that date were removed.");
    }

    public function destroy(CalendarDay $calendarDay): RedirectResponse
    {
        $label = $calendarDay->date->format('D, d M Y');
        $calendarDay->delete();

        return back()->with('status', "Holiday removed for {$label}.");
    }
}
