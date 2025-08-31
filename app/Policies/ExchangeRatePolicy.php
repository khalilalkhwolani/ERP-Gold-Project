<?php

namespace App\Policies;

use App\Models\ExchangeRate;
use App\Models\User;

class ExchangeRatePolicy extends BasePolicy
{
    public function viewAny(User $user): bool { return $this->check($user, 'Manage_Settings'); }
    public function view(User $user, ExchangeRate $rate): bool { return $this->check($user, 'Manage_Settings'); }

    public function create(User $user): bool { return $this->check($user, 'ExchangeRates_Create'); }
    public function update(User $user, ExchangeRate $rate): bool { return $this->check($user, 'ExchangeRates_Edit'); }
    public function delete(User $user, ExchangeRate $rate): bool { return $this->check($user, 'ExchangeRates_Delete'); }
}