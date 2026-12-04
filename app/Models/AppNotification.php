<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AppNotification extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'target_role', 'type', 'title', 'message', 'url', 'read_at', 'data',
    ];

    protected $casts = [
        'read_at' => 'datetime',
        'data' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public static function upsertUnreadChat(int $conversationId, string $targetRole, ?int $userId, array $attributes): self
    {
        $query = static::query()
            ->where('target_role', $targetRole)
            ->where('type', 'chat')
            ->whereNull('read_at')
            ->where('data->conversation_id', $conversationId);

        if ($userId !== null) {
            $query->where('user_id', $userId);
        } else {
            $query->whereNull('user_id');
        }

        $notification = $query->first();
        $payload = array_merge($attributes, [
            'user_id' => $userId,
            'target_role' => $targetRole,
            'type' => 'chat',
            'read_at' => null,
            'data' => array_merge($attributes['data'] ?? [], ['conversation_id' => $conversationId]),
        ]);

        if ($notification) {
            $notification->update($payload);

            return $notification;
        }

        return static::create($payload);
    }
}
