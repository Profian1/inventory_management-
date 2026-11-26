<?php

namespace App\Services;

use App\Models\DailyClosing;

class ClosingService
{
    public function __construct(private ReportService $reports)
    {
    }

    /**
     * Save a new daily closing for a date (one per date).
     */
    public function store(string $date, int $userId, float $countedCash, ?string $notes): DailyClosing
    {
        if (DailyClosing::whereDate('closing_date', $date)->exists()) {
            throw new \RuntimeException('A closing already exists for ' . $date . '.');
        }

        $summary = $this->reports->closingSummary($date);

        return DailyClosing::create([
            'user_id' => $userId,
            'closing_date' => $date,
            'total_sales' => $summary['total_sales'],
            'expected_cash' => $summary['expected_cash'],
            'counted_cash' => $countedCash,
            'variance' => round($countedCash - $summary['expected_cash'], 2),
            'notes' => $notes,
        ]);
    }

    /**
     * Update the counted cash (and notes) of an existing closing.
     */
    public function update(DailyClosing $closing, float $countedCash, ?string $notes): DailyClosing
    {
        $closing->counted_cash = $countedCash;
        $closing->notes = $notes;
        $closing->variance = round($countedCash - (float) $closing->expected_cash, 2);
        $closing->save();

        return $closing;
    }
}
