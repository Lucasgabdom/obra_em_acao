<?php

use App\Actions\GenerateLoanInstallments;
use App\Enums\InstallmentStatus;
use App\Models\Installment;
use App\Models\Loan;

it('gera as parcelas do financiamento no banco', function () {
    $loan = Loan::factory()->create();

    app(GenerateLoanInstallments::class)->handle($loan);

    $installments = $loan->installments;

    expect($installments)->toHaveCount(360)
        ->and($installments->first()->due_date->toDateString())->toBe('2027-01-01')
        ->and($installments->last()->due_date->toDateString())->toBe('2056-12-01')
        ->and($installments->every(fn ($i) => $i->status === InstallmentStatus::Pending))->toBeTrue()
        ->and($installments->sum('amortization_cents'))->toBe(32_000_000);
});

it('mantém o dia correto em meses mais curtos', function () {
    $loan = Loan::factory()->create(['start_date' => '2026-12-31', 'term_months' => 3]);

    app(GenerateLoanInstallments::class)->handle($loan);

    expect($loan->installments->pluck('due_date')->map->toDateString()->all())
        ->toBe(['2027-01-31', '2027-02-28', '2027-03-31']);
});

it('regera as parcelas quando nenhuma foi paga', function () {
    $loan = Loan::factory()->create();
    $action = app(GenerateLoanInstallments::class);

    $action->handle($loan);
    $action->handle($loan);

    expect(Installment::where('loan_id', $loan->id)->count())->toBe(360);
});

it('se recusa a regerar quando há parcela paga', function () {
    $loan = Loan::factory()->create();
    $action = app(GenerateLoanInstallments::class);
    $action->handle($loan);

    $loan->installments()->first()->update(['status' => InstallmentStatus::Paid, 'paid_at' => now()]);

    $action->handle($loan);
})->throws(LogicException::class);
