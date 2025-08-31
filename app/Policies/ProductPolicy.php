<?php

namespace App\Policies;

use App\Models\Product;
use App\Models\User;

class ProductPolicy extends BasePolicy
{
    public function viewAny(User $user): bool { return $this->check($user, 'Manage_Products'); }
    public function view(User $user, Product $product): bool { return $this->check($user, 'Manage_Products'); }

    public function create(User $user): bool { return $this->check($user, 'Inventory_Create'); }
    public function update(User $user, Product $product): bool { return $this->check($user, 'Inventory_Edit'); }
    public function delete(User $user, Product $product): bool { return $this->check($user, 'Inventory_Delete'); }
}