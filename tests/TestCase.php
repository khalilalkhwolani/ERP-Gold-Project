<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    /**
     * Setup the test environment.
     */
    protected function setUp(): void
    {
        parent::setUp();

        // Run migrations for testing
        $this->artisan('migrate', ['--database' => 'sqlite']);

        // Seed basic data if needed
        $this->seedBasicData();
    }

    /**
     * Seed basic data for testing
     */
    protected function seedBasicData(): void
    {
        // Only seed if tables exist and are empty
        try {
            if (\Schema::hasTable('currencies') && \App\Models\Currency::count() === 0) {
                \App\Models\Currency::create([
                    'CurrencyCode' => 'SAR',
                    'CurrencyName' => 'Saudi Riyal',
                    'Symbol' => 'ر.س',
                    'ExchangeRate' => 1.0000,
                    'IsActive' => true,
                    'IsBaseCurrency' => true,
                ]);
            }

            if (\Schema::hasTable('users') && \App\Models\User::count() === 0) {
                \App\Models\User::create([
                    'name' => 'Test User',
                    'email' => 'test@example.com',
                    'password' => bcrypt('password'),
                    'FullName' => 'Test User',
                    'UserName' => 'testuser',
                    'GroupID' => 1,
                ]);
            }
        } catch (\Exception $e) {
            // Ignore seeding errors in testing
        }
    }

    /**
     * Create an authenticated user for testing
     */
    protected function createAuthenticatedUser(): \App\Models\User
    {
        return \App\Models\User::factory()->create([
            'FullName' => 'Test User',
            'UserName' => 'testuser',
            'GroupID' => 1,
        ]);
    }
}
