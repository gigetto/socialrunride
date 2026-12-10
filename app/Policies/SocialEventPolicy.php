<?php

namespace App\Policies;

use App\Models\SocialEvent;
use App\Models\User;

class SocialEventPolicy
{
    public function update(User $user, SocialEvent $event): bool
    {
        return $event->user_id === $user->id;
    }

    public function delete(User $user, SocialEvent $event): bool
    {
        return $event->user_id === $user->id;
    }
}
