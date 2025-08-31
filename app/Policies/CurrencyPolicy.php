<?php

namespace App\Policies;

use App\Models\Currency;
use App\Models\User;

class CurrencyPolicy extends BasePolicy
{
    public function viewAny(User $user): bool { return $this->check($user, 'Manage_Settings'); }
    public function view(User $user, Currency $currency): bool { return $this->check($user, 'Manage_Settings'); }

    public function create(User $user): bool { return $this->check($user, 'Currencies_Create'); }
    public function update(User $user, Currency $currency): bool { return $this->check($user, 'Currencies_Edit'); }
    public function delete(User $user, Currency $currency): bool { return $this->check($user, 'Currencies_Delete'); }
}