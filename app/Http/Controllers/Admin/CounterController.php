<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\CountService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CounterController extends Controller
{
    public function __construct(private CountService $counts) {}

    public function turnOn(Request $request): RedirectResponse
    {
        try {
            $this->counts->turnCounterOn($request->user());
        } catch (DomainException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('status', 'Counter turned on — staff can count now.');
    }

    public function turnOff(Request $request): RedirectResponse
    {
        try {
            $stats = $this->counts->turnCounterOff($request->user());
        } catch (DomainException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('status', "Counter turned off — day closed. {$stats['submitted']} submitted, {$stats['not_submitted']} not submitted.");
    }
}
