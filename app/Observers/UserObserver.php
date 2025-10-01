<?php

namespace App\Observers;

use App\Models\User;
use App\Models\LogActivity;
use Illuminate\Support\Arr;

class UserObserver
{
    /**
     * Handle the User "created" event.
     */
    public function created(User $user): void
    {
        LogActivity::create([
            'user_id'    => auth()->id() ?? 0,
            'action'     => 'insert',
            'table_name' => $user->getTable(),
            'record_id'  => $user->id,
            'data'       => ['snapshot' => $user->only(['name', 'email', 'username', 'camara_id'])],
        ]);
    }

    public function updated(User $user): void
    {
        $before = Arr::only($user->getOriginal(), ['name', 'email', 'username', 'camara_id']);
        $after  = $user->only(['name', 'email', 'username', 'camara_id']);

        $changes = ['before' => $before, 'after' => $after];

        LogActivity::create([
            'user_id'    => auth()->id() ?? 0,
            'action'     => 'update',
            'table_name' => $user->getTable(),
            'record_id'  => $user->id,
            'data'       => $changes,
        ]);
    }

    /**
     * Handle the User "deleted" event.
     */
    public function deleted(User $user): void
    {
        //
    }

    /**
     * Handle the User "restored" event.
     */
    public function restored(User $user): void
    {
        //
    }

    /**
     * Handle the User "force deleted" event.
     */
    public function forceDeleted(User $user): void
    {
        //
    }
}
