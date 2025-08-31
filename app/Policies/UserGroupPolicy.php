<?php

namespace App\Policies;

use App\Models\UserGroup;
use App\Models\User;

class UserGroupPolicy extends BasePolicy
{
    public function viewAny(User $user): bool { return $this->check($user, 'Manage_Settings'); }
    public function view(User $user, UserGroup $group): bool { return $this->check($user, 'Manage_Settings'); }

    public function create(User $user): bool { return $this->check($user, 'Roles_Create'); }
    public function update(User $user, UserGroup $group): bool { return $this->check($user, 'Roles_Edit'); }
    public function delete(User $user, UserGroup $group): bool { return $this->check($user, 'Roles_Delete'); }
}