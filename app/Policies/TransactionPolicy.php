<?php

namespace App\Policies;

use App\Models\Transaction;
use App\Models\User;

class TransactionPolicy extends BasePolicy
{
    public function viewAny(User $user): bool { return $this->check($user, 'Access_Transactions'); }
    public function view(User $user, Transaction $transaction): bool { return $this->check($user, 'Access_Transactions'); }

    public function create(User $user): bool { return $this->check($user, 'Transactions_Create') || $this->check($user, 'Create_Sale_Invoice') || $this->check($user, 'Create_Purchase_Invoice'); }
    public function delete(User $user, Transaction $transaction): bool { return $this->check($user, 'Transactions_Delete'); }
}