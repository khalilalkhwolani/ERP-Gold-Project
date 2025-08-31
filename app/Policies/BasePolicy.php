<?php

namespace App\Policies;

use App\Models\User;

abstract class BasePolicy
{
    protected function check(User $user, string $permission): bool
    {
        return $user->hasPermission($permission);
    }
}