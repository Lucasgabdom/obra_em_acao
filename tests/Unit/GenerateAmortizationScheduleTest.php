<?php

use App\Actions\GenerateAmortizationSchedule;
use App\Enums\LoanSystem;

function schedule(int $principal, int $bps, int $months, LoanSystem $system): array
{
    return (new GenerateAmortizationSchedule)->handle($principal, $bps, $months, $system);
}

it('calcula o SAC com amortização constante', function () {
    $rows = schedule(12_000_000, 1200, 12, LoanSystem::Sac);

    expect($rows)->toHaveCount(12)
        ->and($rows[0]->amortizationCents)->toBe(1_000_000)
        ->and($rows[0]->interestCents)->toBe(120_000)
        ->and($rows[0]->paymentCents())->toBe(1_120_000)
        ->and($rows[1]->interestCents)->toBe(110_000)
        ->and($rows[11]->paymentCents())->toBe(1_010_000);
});

it('calcula o Price com parcela fixa', function () {
    $rows = schedule(12_000_000, 1200, 12, LoanSystem::Price);

    expect($rows[0]->paymentCents())->toBe(1_066_185)
        ->and($rows[0]->interestCents)->toBe(120_000)
        ->and($rows[0]->amortizationCents)->toBe(946_185)
        ->and($rows[1]->paymentCents())->toBe(1_066_185)
        // a última parcela pode diferir poucos centavos por arredondamento
        ->and(abs($rows[11]->paymentCents() - 1_066_185))->toBeLessThanOrEqual(20);
});

it('zera o saldo e amortiza exatamente o valor financiado', function (LoanSystem $system) {
    $rows = schedule(32_000_000, 1050, 360, $system);

    $amortized = array_sum(array_map(fn ($r) => $r->amortizationCents, $rows));

    expect($rows)->toHaveCount(360)
        ->and(end($rows)->balanceCents)->toBe(0)
        ->and($amortized)->toBe(32_000_000);
})->with([LoanSystem::Sac, LoanSystem::Price]);

it('funciona com juros zero', function () {
    $rows = schedule(1_200_000, 0, 12, LoanSystem::Price);

    expect($rows[0]->interestCents)->toBe(0)
        ->and($rows[0]->amortizationCents)->toBe(100_000)
        ->and($rows[11]->balanceCents)->toBe(0);
});

it('rejeita valores inválidos', function () {
    schedule(0, 1050, 360, LoanSystem::Sac);
})->throws(InvalidArgumentException::class);
