<?php

namespace App\Models;

use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission as SpatiePermission;

class Permission extends SpatiePermission
{
    public function getActionLabelAttribute(): string
    {
        if (in_array($this->name, ['admin.orders.orders.index', 'superadmin.manual-orders.index'], true)) {
            return 'Order List';
        }
        if (in_array($this->name, ['admin.orders.orders.create', 'superadmin.manual-orders.create'], true)) {
            return 'Add New Order';
        }

        $last = Str::afterLast($this->name, '.');

        return match ($last) {
            'index'   => 'View list',
            'create'  => 'Create',
            'edit'    => 'Edit',
            'show'    => 'View details',
            'destroy' => 'Delete',
            default   => Str::headline($last),
        };
    }
}
