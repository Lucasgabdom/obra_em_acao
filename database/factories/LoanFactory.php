<?php

namespace Database\Factories;

use App\Models\Loan;
use App\Enums\LoanSystem;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Loan>
 */
class LoanFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => 'Apartamento',
            'principal_cents' => 32_000_000,
            'annual_rate_bps' => 1050,
            'term_months' => 360,
            'system' => LoanSystem::Price,
            'start_date' => '2026-12-01',
        ];
    }
}
