<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreClosingRequest;
use App\Models\DailyClosing;
use App\Services\ClosingService;
use App\Services\ReportService;
use Illuminate\Http\Request;

class ClosingController extends Controller
{
    public function __construct(
        private ReportService $reports,
        private ClosingService $closingService,
    ) {
    }

    public function index(Request $request)
    {
        $date = $request->query('date', now()->toDateString());
        $summary = $this->reports->closingSummary($date);
        $closing = DailyClosing::whereDate('closing_date', $date)->first();

        return view('closing.index', compact('date', 'summary', 'closing'));
    }

    public function store(StoreClosingRequest $request)
    {
        $date = $request->input('date', now()->toDateString());

        try {
            $closing = $this->closingService->store(
                $date,
                auth()->id(),
                (float) $request->input('counted_cash'),
                $request->input('notes'),
            );
        } catch (\RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('closing.index', ['date' => $date])
            ->with('success', 'Closing for ' . $date . ' saved.');
    }

    public function update(StoreClosingRequest $request, DailyClosing $closing)
    {
        $this->closingService->update(
            $closing,
            (float) $request->input('counted_cash'),
            $request->input('notes'),
        );

        return redirect()->route('closing.index', ['date' => $closing->closing_date->toDateString()])
            ->with('success', 'Closing updated.');
    }

    public function history()
    {
        $closings = DailyClosing::with('user')->orderByDesc('closing_date')->get();

        return view('closing.history', compact('closings'));
    }

    public function print(DailyClosing $closing)
    {
        $summary = $this->reports->closingSummary($closing->closing_date->toDateString());

        return view('closing.print', compact('closing', 'summary'));
    }
}
