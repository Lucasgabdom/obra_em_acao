<?php

use App\Actions\GenerateLoanInstallments;
use App\Actions\RegisterInstallmentPayment;
use App\Enums\InstallmentStatus;
use App\Models\Loan;

beforeEach(function () {
    $this->loan = Loan::factory()->create(['term_months' => 3]);
    app(GenerateLoanInstallments::class)->handle($this->loan);
    $this->installments = $this->loan->installments;
});

it('registra o pagamento da primeira parcela em aberto', function () {
    app(RegisterInstallmentPayment::class)->handle($this->installments[0]);

    expect($this->installments[0]->fresh()->status)->toBe(InstallmentStatus::Paid)
        ->and($this->installments[0]->fresh()->paid_at)->not->toBeNull();
});

it('exige pagar as parcelas anteriores primeiro', function () {
    app(RegisterInstallmentPayment::class)->handle($this->installments[1]);
})->throws(LogicException::class, 'anteriores');

it('não deixa pagar duas vezes', function () {
    $action = app(RegisterInstallmentPayment::class);
    $action->handle($this->installments[0]);
    $action->handle($this->installments[0]->fresh());
})->throws(LogicException::class, 'já foi paga');
