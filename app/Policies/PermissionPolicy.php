<?php

namespace App\Policies;

use App\Models\Permission;
use App\Models\User;

class PermissionPolicy extends BasePolicy
{
    public function viewAny(User $user): bool { return $this->check($user, 'Manage_Settings'); }
    public function view(User $user, Permission $permission): bool { return $this->check($user, 'Manage_Settings'); }
    public function create(User $user): bool { return $this->check($user, 'Manage_Settings'); }
    public function update(User $user, Permission $permission): bool { return $this->check($user, 'Manage_Settings'); }
    public function delete(User $user, Permission $permission): bool { return $this->check($user, 'Manage_Settings'); }
}