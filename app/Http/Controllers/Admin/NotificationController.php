<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AppNotification;

class NotificationController extends Controller
{
    public function popup()
    {
        $items = AppNotification::where('target_role', 'admin')
            ->whereNull('read_at')
            ->latest('id')
            ->limit(5)
            ->get();

        if ($items->isNotEmpty()) {
            AppNotification::whereIn('id', $items->pluck('id'))->update(['read_at' => now()]);
        }

        return response()->json([
            'notifications' => $items->map(fn ($n) => [
                'id' => $n->id,
                'type' => $n->type,
                'title' => $n->title,
                'message' => $n->message,
                'url' => $n->url,
                'time' => $n->created_at?->format('H:i'),
            ])->values(),
        ]);
    }
}
