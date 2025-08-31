<?php

namespace App\Policies;

use App\Models\Payment;
use App\Models\User;

class PaymentPolicy extends BasePolicy
{
    public function viewAny(User $user): bool { return $this->check($user, 'Receive_Payments'); }
    public function view(User $user, Payment $payment): bool { return $this->check($user, 'Receive_Payments'); }

    public function create(User $user): bool { return $this->check($user, 'Payments_Create') || $this->check($user, 'Receive_Payments'); }
    public function delete(User $user, Payment $payment): bool { return $this->check($user, 'Payments_Delete'); }
}