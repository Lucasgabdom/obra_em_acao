<?php

namespace App\Data;

final readonly class ScheduleRow
{
    public function __construct(
        public int $number,
        public int $amortizationCents,
        public int $interestCents,
        public int $balanceCents,
    ) {}

    public function paymentCents(): int
    {
        return $this->amortizationCents + $this->interestCents;
    }
}
