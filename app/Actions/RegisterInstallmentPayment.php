<?php

namespace App\Actions;

use App\Enums\InstallmentStatus;
use App\Models\Installment;
use Carbon\CarbonInterface;
use LogicException;

class RegisterInstallmentPayment
{
    public function handle(Installment $installment, ?CarbonInterface $paidAt = null): Installment
    {
        if ($installment->status === InstallmentStatus::Paid) {
            throw new LogicException('Esta parcela já foi paga.');
        }

        $hasEarlierPending = Installment::where('loan_id', $installment->loan_id)
            ->where('number', '<', $installment->number)
            ->where('status', InstallmentStatus::Pending)
            ->exists();

        if ($hasEarlierPending) {
            throw new LogicException('Pague primeiro as parcelas anteriores.');
        }

        $installment->update([
            'status' => InstallmentStatus::Paid,
            'paid_at' => $paidAt ?? now(),
        ]);

        return $installment;
    }
}
