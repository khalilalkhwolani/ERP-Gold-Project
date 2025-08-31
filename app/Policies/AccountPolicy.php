<?php

namespace App\Policies;

use App\Models\Account;
use App\Models\User;

class AccountPolicy extends BasePolicy
{
    public function viewAny(User $user): bool { return $this->check($user, 'Manage_Accounts'); }
    public function view(User $user, Account $account): bool { return $this->check($user, 'Manage_Accounts'); }

    public function create(User $user): bool { return $this->check($user, 'Accounts_Create'); }
    public function update(User $user, Account $account): bool { return $this->check($user, 'Accounts_Edit'); }
    public function delete(User $user, Account $account): bool { return $this->check($user, 'Accounts_Delete'); }
}