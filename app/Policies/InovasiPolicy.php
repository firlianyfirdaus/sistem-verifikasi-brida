<?php

namespace App\Policies;

use App\Models\Inovasi;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class InovasiPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasRole('Inovator') && $user->id_opd !== null;
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Inovasi $inovasi): bool
    {
        return $user->id_opd == $inovasi->opd_pengusul;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->hasRole('Inovator') && $user->id_opd !== null;
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Inovasi $inovasi): bool
    {
        return $user->id_opd == $inovasi->opd_pengusul;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Inovasi $inovasi): bool
    {
        return $user->hasRole('Inovator') && $user->id_opd == $inovasi->opd_pengusul;
    }
}
