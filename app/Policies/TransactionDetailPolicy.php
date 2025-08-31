<?php

namespace App\Policies;

use App\Models\TransactionDetail;
use App\Models\User;

class TransactionDetailPolicy extends BasePolicy
{
    public function viewAny(User $user): bool { return $this->check($user, 'Access_Transactions'); }
    public function view(User $user, TransactionDetail $detail): bool { return $this->check($user, 'Access_Transactions'); }
}