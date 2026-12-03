<?php

use App\Actions\GenerateLoanInstallments;
use App\Actions\RegisterInstallmentPayment;
use App\Enums\InstallmentStatus;
use App\Enums\LoanSystem;
use App\Models\Installment;
use App\Models\Loan;
use App\Support\Money;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Financiamento')] class extends Component {
    public string $name = 'Apartamento';
    public string $principal = '';
    public string $rate = '';
    public string $term = '360';
    public string $system = 'price';
    public string $startDate = '';

    public function mount(): void
    {
        $this->startDate = now()->toDateString();
    }

    #[Computed]
    public function loan(): ?Loan
    {
        return Loan::where('user_id', Auth::id())->first();
    }

    #[Computed]
    public function upcoming()
    {
        return $this->loan->installments()
            ->where('status', InstallmentStatus::Pending)
            ->limit(12)
            ->get();
    }

    #[Computed]
    public function summary(): array
    {
        $loan = $this->loan;
        $paid = $loan->installments()->where('status', InstallmentStatus::Paid);

        $paidCount = $paid->count();
        $amortized = (int) $paid->sum('amortization_cents');

        return [
            'paidCount' => $paidCount,
            'total' => $loan->term_months,
            'percent' => round($paidCount / $loan->term_months * 100, 1),
            'balance' => $loan->principal_cents - $amortized,
            'next' => $this->upcoming->first(),
        ];
    }

    public function save(GenerateLoanInstallments $generate): void
    {
        $data = $this->validate([
            'name' => ['required', 'string', 'max:80'],
            'principal' => ['required', 'numeric', 'min:1'],
            'rate' => ['required', 'numeric', 'min:0', 'max:60'],
            'term' => ['required', 'integer', 'min:1', 'max:480'],
            'system' => ['required', Rule::enum(LoanSystem::class)],
            'startDate' => ['required', 'date'],
        ]);

        $loan = Loan::create([
            'user_id' => Auth::id(),
            'name' => $data['name'],
            'principal_cents' => (int) round($data['principal'] * 100),
            'annual_rate_bps' => (int) round($data['rate'] * 100),
            'term_months' => (int) $data['term'],
            'system' => $data['system'],
            'start_date' => $data['startDate'],
        ]);

        $generate->handle($loan);
    }

    public function pay(int $installmentId, RegisterInstallmentPayment $register): void
    {
        $installment = Installment::whereHas('loan', fn ($q) => $q->where('user_id', Auth::id()))
            ->findOrFail($installmentId);

        try {
            $register->handle($installment);
        } catch (LogicException $e) {
            $this->addError('pay', $e->getMessage());
        }
    }
}; ?>

<section class="mx-auto w-full max-w-5xl space-y-8">
    <div>
        <flux:heading size="xl" level="1">{{ __('Financiamento') }}</flux:heading>
        <flux:subheading>{{ __('O alicerce da casa') }}</flux:subheading>
    </div>

    @if (! $this->loan)
        <form wire:submit="save" class="max-w-xl space-y-5 rounded-2xl border border-zinc-200 bg-zinc-50 p-6 dark:border-zinc-700 dark:bg-zinc-900">
            <flux:heading size="lg">{{ __('Cadastrar contrato') }}</flux:heading>
            <flux:input wire:model="name" :label="__('Nome')" />
            <div class="grid gap-4 sm:grid-cols-2">
                <flux:input wire:model="principal" type="number" step="0.01" :label="__('Valor financiado (R$)')" />
                <flux:input wire:model="rate" type="number" step="0.01" :label="__('Juros nominais (% ao ano)')" />
                <flux:input wire:model="term" type="number" :label="__('Prazo (meses)')" />
                <flux:input wire:model="startDate" type="date" :label="__('Data do contrato')" />
            </div>
            <flux:select wire:model="system" :label="__('Sistema de amortização')">
                <flux:select.option value="price">Price (parcela fixa)</flux:select.option>
                <flux:select.option value="sac">SAC (parcela decrescente)</flux:select.option>
            </flux:select>
            <flux:button type="submit" variant="primary">{{ __('Gerar parcelas') }}</flux:button>
        </form>
    @else
        @php($s = $this->summary)

        <div class="grid gap-4 md:grid-cols-3">
            <div class="rounded-2xl border border-zinc-200 bg-zinc-50 p-5 dark:border-zinc-700 dark:bg-zinc-900">
                <flux:text size="sm">{{ __('Próxima parcela') }}</flux:text>
                <div class="mt-1 text-3xl font-semibold">
                    {{ $s['next'] ? Money::brl($s['next']->totalCents()) : '—' }}
                </div>
                @if ($s['next'])
                    <flux:text size="sm">{{ __('vence em') }} {{ $s['next']->due_date->format('d/m/Y') }}</flux:text>
                @endif
            </div>

            <div class="rounded-2xl border border-zinc-200 bg-zinc-50 p-5 dark:border-zinc-700 dark:bg-zinc-900">
                <flux:text size="sm">{{ __('Saldo devedor') }}</flux:text>
                <div class="mt-1 text-3xl font-semibold">{{ Money::brl($s['balance']) }}</div>
                <flux:text size="sm">{{ __('de') }} {{ Money::brl($this->loan->principal_cents) }}</flux:text>
            </div>

            <div class="rounded-2xl border border-zinc-200 bg-zinc-50 p-5 dark:border-zinc-700 dark:bg-zinc-900">
                <flux:text size="sm">{{ __('Parcelas pagas') }}</flux:text>
                <div class="mt-1 text-3xl font-semibold">{{ $s['paidCount'] }} <span class="text-lg font-normal text-zinc-500">/ {{ $s['total'] }}</span></div>
                <div class="mt-3 h-2 overflow-hidden rounded-full bg-zinc-200 dark:bg-zinc-700">
                    <div class="h-full rounded-full bg-accent" style="width: {{ max($s['percent'], 1) }}%"></div>
                </div>
                <flux:text size="sm" class="mt-1">{{ $s['percent'] }}%</flux:text>
            </div>
        </div>

        @error('pay')
        <flux:callout variant="danger" icon="exclamation-triangle" :heading="$message" />
        @enderror

        <div>
            <flux:heading size="lg" class="mb-3">{{ __('Próximas parcelas') }}</flux:heading>
            <flux:table>
                <flux:table.columns>
                    <flux:table.column>Nº</flux:table.column>
                    <flux:table.column>{{ __('Vencimento') }}</flux:table.column>
                    <flux:table.column>{{ __('Parcela') }}</flux:table.column>
                    <flux:table.column>{{ __('Juros') }}</flux:table.column>
                    <flux:table.column>{{ __('Amortização') }}</flux:table.column>
                    <flux:table.column></flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @foreach ($this->upcoming as $installment)
                        <flux:table.row :key="$installment->id">
                            <flux:table.cell>{{ $installment->number }}</flux:table.cell>
                            <flux:table.cell>
                                {{ $installment->due_date->format('d/m/Y') }}
                                @if ($installment->due_date->isPast())
                                    <flux:badge color="red" size="sm">{{ __('Atrasada') }}</flux:badge>
                                @endif
                            </flux:table.cell>
                            <flux:table.cell>{{ Money::brl($installment->totalCents()) }}</flux:table.cell>
                            <flux:table.cell>{{ Money::brl($installment->interest_cents) }}</flux:table.cell>
                            <flux:table.cell>{{ Money::brl($installment->amortization_cents) }}</flux:table.cell>
                            <flux:table.cell>
                                @if ($loop->first)
                                    <flux:button size="sm" variant="primary"
                                                 wire:click="pay({{ $installment->id }})"
                                                 wire:confirm="{{ __('Registrar o pagamento desta parcela?') }}">
                                        {{ __('Pagar') }}
                                    </flux:button>
                                @endif
                            </flux:table.cell>
                        </flux:table.row>
                    @endforeach
                </flux:table.rows>
            </flux:table>
        </div>
    @endif
</section>
