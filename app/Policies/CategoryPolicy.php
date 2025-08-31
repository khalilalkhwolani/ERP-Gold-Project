<?php

namespace App\Policies;

use App\Models\Category;
use App\Models\User;

class CategoryPolicy extends BasePolicy
{
    public function viewAny(User $user): bool { return $this->check($user, 'Manage_Settings'); }
    public function view(User $user, Category $category): bool { return $this->check($user, 'Manage_Settings'); }

    public function create(User $user): bool { return $this->check($user, 'Categories_Create'); }
    public function update(User $user, Category $category): bool { return $this->check($user, 'Categories_Edit'); }
    public function delete(User $user, Category $category): bool { return $this->check($user, 'Categories_Delete'); }
}