<?php

namespace App\Policies;

use App\Models\User as UserModel;
use App\Models\User;

class UserPolicy extends BasePolicy
{
    public function viewAny(User $user): bool { return $this->check($user, 'Manage_Users'); }
    public function view(User $user, UserModel $model): bool { return $this->check($user, 'Manage_Users'); }

    public function create(User $user): bool { return $this->check($user, 'Users_Create'); }
    public function update(User $user, UserModel $model): bool { return $this->check($user, 'Users_Edit'); }
    public function delete(User $user, UserModel $model): bool { return $this->check($user, 'Users_Delete'); }
}