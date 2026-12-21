<?php

namespace App\Policies;

use App\Models\Opd;
use App\Models\User;

class OpdPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('master_data.manage');
    }

    public function create(User $user): bool
    {
        return $user->can('master_data.manage');
    }

    public function update(User $user, Opd $opd): bool
    {
        return $user->can('master_data.manage');
    }

    public function toggleActive(User $user, Opd $opd): bool
    {
        return $user->can('master_data.manage');
    }
}
