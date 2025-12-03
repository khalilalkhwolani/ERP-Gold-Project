<?php

namespace Database\Factories;

use App\Models\Currency;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Currency>
 */
class CurrencyFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Currency::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $currencies = [
            ['code' => 'USD', 'name' => 'US Dollar', 'symbol' => '$'],
            ['code' => 'YER', 'name' => 'Yemeni', 'symbol' => 'ر.ي'],
            ['code' => 'SAR', 'name' => 'Saudi Riyal', 'symbol' => 'ر.س'],
            ['code' => 'AED', 'name' => 'UAE Dirham', 'symbol' => 'د.إ'],
            ['code' => 'KWD', 'name' => 'Kuwaiti Dinar', 'symbol' => 'د.ك'],
        ];

        $currency = $this->faker->randomElement($currencies);

        return [
            'CurrencyCode' => $currency['code'],
            'CurrencyName' => $currency['name'],
            'Symbol' => $currency['symbol'],
            'ExchangeRate' => $this->faker->randomFloat(4, 0.1, 10),
            'IsActive' => true,
            'IsBaseCurrency' => false,
            'DecimalPlaces' => 2,
            'RoundingMethod' => 'Round',
            'LastUpdated' => now(),
        ];
    }

    /**
     * Indicate that this is the base currency.
     */
    public function base(): static
    {
        return $this->state(fn (array $attributes) => [
            'IsBaseCurrency' => true,
            'ExchangeRate' => 1.0000,
        ]);
    }

    /**
     * Indicate that the currency is inactive.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'IsActive' => false,
        ]);
    }
}
