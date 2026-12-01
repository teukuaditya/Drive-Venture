<?php

namespace App\Policies;

use App\Models\Conversation;
use App\Models\User;

class ConversationPolicy
{
    public function view(User $user, Conversation $conversation): bool
    {
        if (($user->role ?? null) === 'admin') {
            return true;
        }

        return (int) $conversation->user_id === (int) $user->id;
    }

    public function respond(User $user, Conversation $conversation): bool
    {
        return $this->view($user, $conversation);
    }
}
