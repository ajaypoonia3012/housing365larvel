<?php

namespace App\Crm\Leasing\Services;

use Carbon\Carbon;

class MoveInCalculatorService
{
    /**
     * Calculate exact pro-rated rent for a mid-month move-in date.
     *
     * @return array{is_prorated: bool, days_in_month: int, billable_days: int, daily_rate: float, prorated_rent: float}
     */
    public function calculateProratedRent(float $monthlyRent, Carbon $moveInDate): array
    {
        $daysInMonth = $moveInDate->daysInMonth;
        $dailyRate = $daysInMonth > 0 ? round($monthlyRent / $daysInMonth, 4) : 0.0;

        if ($moveInDate->day === 1) {
            return [
                'is_prorated' => false,
                'days_in_month' => $daysInMonth,
                'billable_days' => $daysInMonth,
                'daily_rate' => round($dailyRate, 2),
                'prorated_rent' => round($monthlyRent, 2),
            ];
        }

        $billableDays = max(1, ($daysInMonth - $moveInDate->day) + 1);
        $prorated = round(($monthlyRent / $daysInMonth) * $billableDays, 2);

        return [
            'is_prorated' => true,
            'days_in_month' => $daysInMonth,
            'billable_days' => $billableDays,
            'daily_rate' => round($dailyRate, 2),
            'prorated_rent' => $prorated,
        ];
    }

    /**
     * @return array{is_prorated: bool, days_in_month: int, billable_days: int, daily_rate: float, prorated_rent: float, security_deposit: float, pet_deposit: float, move_in_fee: float, total_move_in_due: float}
     */
    public function calculateMoveInSummary(
        float $monthlyRent,
        Carbon $moveInDate,
        float $securityDeposit = 0.0,
        float $petDeposit = 0.0,
        float $moveInFee = 0.0
    ): array {
        $rent = $this->calculateProratedRent($monthlyRent, $moveInDate);
        $total = round(
            $rent['prorated_rent'] + $securityDeposit + $petDeposit + $moveInFee,
            2
        );

        return array_merge($rent, [
            'security_deposit' => round($securityDeposit, 2),
            'pet_deposit' => round($petDeposit, 2),
            'move_in_fee' => round($moveInFee, 2),
            'total_move_in_due' => $total,
        ]);
    }
}
