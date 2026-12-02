<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Conversation;
use App\Models\Message;
use Carbon\Carbon;

trait FormatsChatMessages
{
    protected function serializeChatMessage(Message $m, int $authId, ?Conversation $conversation = null): array
    {
        $created = $m->created_at;
        $isMine = (int) $m->sender_id === $authId;
        $isRead = false;
        if ($isMine && $conversation) {
            $readAt = $m->is_admin ? $conversation->user_last_read_at : $conversation->admin_last_read_at;
            $isRead = $readAt && $created && $created->lte($readAt);
        }

        $product = null;
        $p = $m->relationLoaded('product') ? $m->product : $m->product()->select('id', 'title', 'price', 'image')->first();
        if ($p) {
            $product = [
                'id' => $p->id,
                'title' => $p->title,
                'price' => (int) $p->price,
                'price_formatted' => 'Rp ' . number_format((int) $p->price, 0, ',', '.'),
                'image_url' => $p->primaryImageUrl(),
                'url' => route('user.products.show', $p->id),
            ];
        }

        $senderName = $m->is_admin
            ? 'Admin'
            : ($m->sender?->name ?? ($isMine ? 'You' : 'User'));

        return [
            'id' => $m->id,
            'body' => $m->body,
            'image_url' => $m->image_url,
            'is_admin' => (bool) $m->is_admin,
            'is_mine' => $isMine,
            'is_read' => (bool) $isRead,
            'sender_name' => $senderName,
            'created_at' => $created?->format('H:i'),
            'created_at_iso' => $created?->toIso8601String(),
            'date_key' => $created?->format('Y-m-d'),
            'date_label' => $this->chatDateLabel($created),
            'product' => $product,
        ];
    }

    protected function chatDateLabel($date): ?string
    {
        if (! $date) {
            return null;
        }
        $d = Carbon::parse($date)->startOfDay();
        $today = now()->startOfDay();
        if ($d->equalTo($today)) {
            return 'Hari ini';
        }
        if ($d->equalTo($today->copy()->subDay())) {
            return 'Kemarin';
        }

        return $d->translatedFormat('d F Y');
    }
}
