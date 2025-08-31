<?php

namespace App\Policies;

use App\Models\AccountBalance;
use App\Models\User;

class AccountBalancePolicy extends BasePolicy
{
    public function viewAny(User $user): bool { return $this->check($user, 'Manage_Accounts'); }
    public function view(User $user, AccountBalance $balance): bool { return $this->check($user, 'Manage_Accounts'); }
}