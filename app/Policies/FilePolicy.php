<?php

namespace App\Policies;

use App\Models\File;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Support\Facades\Gate;

class FilePolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view the model.
     *
     * @param  \App\Models\User|null  $user
     * @param  \App\Models\File  $file
     * @return mixed
     */
    public function view(?User $user, File $file)
    {
        if (!$user) {
            return false;
        }

        if ($file->agendamento->publicado == 'Sim') {
            return true;
        }

        return $user->id == $file->agendamento->user_id
            || $user->codpes == $file->agendamento->numero_usp_do_orientador
            || Gate::forUser($user)->allows('admin')
            || in_array($user->codpes, explode(',', trim(env('CODPES_BIBLIOTECA'))));
    }

    /**
     * Determine whether the user can create models.
     *
     * @param  \App\Models\User  $user
     * @return mixed
     */
    public function create(User $user)
    {
        //
    }

    /**
     * Determine whether the user can update the model.
     *
     * @param  \App\Models\User  $user
     * @param  \App\Models\File  $file
     * @return mixed
     */
    public function update(User $user, File $file)
    {
        //
    }

    /**
     * Determine whether the user can delete the model.
     *
     * @param  \App\Models\User  $user
     * @param  \App\Models\File  $file
     * @return mixed
     */
    public function delete(User $user, File $file)
    {
        # O arquivo só pode ser apagado nas condições:
        # pelo owner
        # nos status: em elaboração e aprovado com correção
        $status = ["Em Elaboração","Aprovado C/ Correções"];
        if(in_array($file->agendamento->status,$status) && ($file->agendamento->user_id == $user->id or Gate::forUser($user)->allows('admin'))){
           return true;
        }
        return false;
    }

    /**
     * Determine whether the user can restore the model.
     *
     * @param  \App\Models\User  $user
     * @param  \App\Models\File  $file
     * @return mixed
     */
    public function restore(User $user, File $file)
    {
        //
    }

    /**
     * Determine whether the user can permanently delete the model.
     *
     * @param  \App\Models\User  $user
     * @param  \App\Models\File  $file
     * @return mixed
     */
    public function forceDelete(User $user, File $file)
    {
        //
    }
}
