<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TransactionStatusLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'transaction_id',
        'type',
        'old_status',
        'new_status',
        'actor',
        'note',
    ];

    public function transaction()
    {
        return $this->belongsTo(Transaction::class);
    }
}
