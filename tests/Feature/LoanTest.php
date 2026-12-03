<?php

use App\Enums\InstallmentStatus;
use App\Enums\LoanSystem;
use App\Models\Installment;
use App\Models\Loan;
use App\Models\User;

it('guarda o financiamento com enums e centavos', function () {
    $loan = Loan::create([
        'user_id' => User::factory()->create()->id,
        'name' => 'Apartamento',
        'principal_cents' => 32_000_000,
        'annual_rate_bps' => 1050,
        'term_months' => 360,
        'system' => LoanSystem::Price,
        'start_date' => '2026-12-01',
    ]);

    $installment = Installment::create([
        'loan_id' => $loan->id,
        'number' => 1,
        'due_date' => '2027-01-01',
        'amortization_cents' => 40_000,
        'interest_cents' => 280_000,
        'insurance_cents' => 5_000,
    ]);

    expect($loan->fresh()->system)->toBe(LoanSystem::Price)
        ->and($installment->fresh()->status)->toBe(InstallmentStatus::Pending)
        ->and($installment->totalCents())->toBe(325_000)
        ->and($loan->installments)->toHaveCount(1);
});
