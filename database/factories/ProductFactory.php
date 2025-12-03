<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\Account;
use App\Models\Currency;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Product>
 */
class ProductFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Product::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $goldTypes = [
            'خاتم ذهب عيار 21',
            'سلسلة ذهب عيار 18',
            'أسوارة ذهب عيار 22',
            'قلادة ذهب عيار 21',
            'حلق ذهب عيار 18',
            'دبلة ذهب عيار 21',
            'خلخال ذهب عيار 22',
            'بروش ذهب عيار 18',
        ];

        return [
            'ProductName' => $this->faker->randomElement($goldTypes),
            'ProductCode' => $this->faker->unique()->numerify('GOLD###'),
            'Description' => $this->faker->sentence(),
            'Category' => $this->faker->randomElement(['خواتم', 'سلاسل', 'أساور', 'قلائد', 'أحجار كريمة']),
            'UnitPrice' => $this->faker->randomFloat(2, 100, 5000),
            'CostPrice' => $this->faker->randomFloat(2, 50, 3000),
            'Weight' => $this->faker->randomFloat(3, 1, 50),
            'Purity' => $this->faker->randomElement(['18', '21', '22', '24']),
            'StockQuantity' => $this->faker->numberBetween(0, 100),
            'MinStockLevel' => $this->faker->numberBetween(1, 10),
            'MaxStockLevel' => $this->faker->numberBetween(50, 200),
            'IsActive' => true,
            'Barcode' => $this->faker->unique()->ean13(),
            'Supplier' => Account::factory()->supplier(),
            'CurrencyID' => Currency::factory(),
            'CreatedDate' => $this->faker->dateTimeBetween('-1 year', 'now'),
            'LastModified' => now(),
        ];
    }

    /**
     * Indicate that the product is inactive.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'IsActive' => false,
        ]);
    }

    /**
     * Indicate that the product is out of stock.
     */
    public function outOfStock(): static
    {
        return $this->state(fn (array $attributes) => [
            'StockQuantity' => 0,
        ]);
    }

    /**
     * Indicate that the product is low stock.
     */
    public function lowStock(): static
    {
        return $this->state(fn (array $attributes) => [
            'StockQuantity' => $this->faker->numberBetween(1, 5),
        ]);
    }
}
