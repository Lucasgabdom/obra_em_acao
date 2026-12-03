<?php

namespace App\Actions;

use App\Data\ScheduleRow;
use App\Enums\InstallmentStatus;
use App\Models\Installment;
use App\Models\Loan;
use Illuminate\Support\Facades\DB;
use LogicException;

class GenerateLoanInstallments
{
    public function __construct(
        private GenerateAmortizationSchedule $schedule,
    ) {}

    public function handle(Loan $loan): void
    {
        $alreadyPaid = Installment::where('loan_id', $loan->id)
            ->where('status', InstallmentStatus::Paid)
            ->exists();

        if ($alreadyPaid) {
            throw new LogicException('Não é possível regerar parcelas de um financiamento com parcelas pagas.');
        }

        $rows = $this->schedule->handle(
            $loan->principal_cents,
            $loan->annual_rate_bps,
            $loan->term_months,
            $loan->system,
        );

        $now = now();

        $records = array_map(fn (ScheduleRow $row) => [
            'loan_id' => $loan->id,
            'number' => $row->number,
            'due_date' => $loan->start_date->copy()->addMonthsNoOverflow($row->number)->toDateString(),
            'amortization_cents' => $row->amortizationCents,
            'interest_cents' => $row->interestCents,
            'insurance_cents' => 0,
            'status' => InstallmentStatus::Pending->value,
            'paid_at' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ], $rows);

        DB::transaction(function () use ($loan, $records) {
            Installment::where('loan_id', $loan->id)->delete();

            foreach (array_chunk($records, 100) as $chunk) {
                Installment::insert($chunk);
            }
        });
    }
}
