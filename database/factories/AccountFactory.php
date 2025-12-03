<?php

namespace Database\Factories;

use App\Models\Account;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Account>
 */
class AccountFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Account::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'AccountName' => $this->faker->company(),
            'AccountType' => $this->faker->randomElement(['Customer', 'Supplier', 'Bank', 'Cash']),
            'IsActive' => true,
            'is_group' => false,
            'ParentAccountID' => null,
            'AccountCode' => $this->faker->unique()->numerify('ACC###'),
            'Description' => $this->faker->sentence(),
            'OpeningBalance' => $this->faker->randomFloat(2, 0, 10000),
            'CreditLimit' => $this->faker->randomFloat(2, 0, 50000),
            'ContactInfo' => $this->faker->phoneNumber(),
            'Address' => $this->faker->address(),
            'TaxNumber' => $this->faker->numerify('TAX#########'),
        ];
    }

    /**
     * Indicate that the account is a customer.
     */
    public function customer(): static
    {
        return $this->state(fn (array $attributes) => [
            'AccountType' => 'Customer',
        ]);
    }

    /**
     * Indicate that the account is a supplier.
     */
    public function supplier(): static
    {
        return $this->state(fn (array $attributes) => [
            'AccountType' => 'Supplier',
        ]);
    }

    /**
     * Indicate that the account is inactive.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'IsActive' => false,
        ]);
    }
}
