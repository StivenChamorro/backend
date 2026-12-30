<?php

namespace App\Policies;

use App\Models\Children;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ChildPolicy
{
    public function view(User $user, Children $child): Response
    {
        return $this->ownsOrAdmin($user, $child)
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function update(User $user, Children $child): Response
    {
        return $this->ownsOrAdmin($user, $child)
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function delete(User $user, Children $child): Response
    {
        return $this->ownsOrAdmin($user, $child)
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    private function ownsOrAdmin(User $user, Children $child): bool
    {
        return $user->hasRole('admin') || $child->user_id === $user->id;
    }
}
