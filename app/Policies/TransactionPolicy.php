<?php

namespace App\Policies;

use App\Models\Transaction;
use App\Models\User;

class TransactionPolicy
{
    public function view(User $user, Transaction $transaction): bool
    {
        return $user->role === 'admin' || (int) $transaction->user_id === (int) $user->id;
    }
}
