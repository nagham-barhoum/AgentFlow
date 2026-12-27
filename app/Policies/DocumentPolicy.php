<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Document;
use App\Models\User;

class DocumentPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role, [UserRole::Admin, UserRole::Staff], true);
    }

    public function view(User $user, Document $document): bool
    {
        return $this->viewAny($user);
    }

    public function changeStatus(User $user, Document $document): bool
    {
        return $user->role === UserRole::Admin;
    }

    public function uploadVersion(User $user, Document $document): bool
    {
        return $user->role === UserRole::Admin;
    }

    public function create(User $user): bool
    {
        return $user->role === UserRole::Admin;
    }
}
