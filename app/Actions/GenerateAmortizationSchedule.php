<?php

namespace App\Actions;

use App\Data\ScheduleRow;
use App\Enums\LoanSystem;
use InvalidArgumentException;

class GenerateAmortizationSchedule
{
    /**
     * @return list<ScheduleRow>
     */
    public function handle(
        int $principalCents,
        int $annualRateBps,
        int $termMonths,
        LoanSystem $system,
    ): array {
        if ($principalCents <= 0 || $termMonths <= 0 || $annualRateBps < 0) {
            throw new InvalidArgumentException('Valor, prazo e taxa devem ser válidos.');
        }

        $monthlyRate = $annualRateBps / 10_000 / 12;
        $payment = $this->priceInstallment($principalCents, $monthlyRate, $termMonths);
        $sacAmortization = (int) round($principalCents / $termMonths);

        $balance = $principalCents;
        $rows = [];

        for ($number = 1; $number <= $termMonths; $number++) {
            $interest = (int) round($balance * $monthlyRate);

            $amortization = match ($system) {
                LoanSystem::Sac => $sacAmortization,
                LoanSystem::Price => $payment - $interest,
            };

            // A última parcela absorve os arredondamentos e zera o saldo.
            if ($number === $termMonths) {
                $amortization = $balance;
            }

            $amortization = min($amortization, $balance);
            $balance -= $amortization;

            $rows[] = new ScheduleRow($number, $amortization, $interest, $balance);
        }

        return $rows;
    }

    private function priceInstallment(int $principalCents, float $monthlyRate, int $termMonths): int
    {
        if ($monthlyRate === 0.0) {
            return (int) round($principalCents / $termMonths);
        }

        return (int) round(
            $principalCents * $monthlyRate / (1 - (1 + $monthlyRate) ** -$termMonths)
        );
    }
}
