<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AppNotification;
use App\Models\Conversation;
use App\Models\Message;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ChatController extends Controller
{
    public function index(Request $request)
    {
        $conversations = Conversation::with(['user:id,name,email', 'latestMessage'])
            ->withCount(['messages as unread_count' => function ($q) {
                $q->where('is_admin', false)
                  ->where(function ($qq) {
                      $qq->whereNull('conversations.admin_last_read_at')
                         ->orWhereColumn('messages.created_at', '>', 'conversations.admin_last_read_at');
                  });
            }])
            ->orderByDesc('last_message_at')
            ->orderByDesc('id')
            ->get();

        $selected = null;
        $messages = collect();
        $selectedId = $request->query('conversation');
        if ($selectedId) {
            $selected = Conversation::with('user:id,name,email')->find($selectedId);
        }
        if (! $selected && $conversations->isNotEmpty()) {
            $selected = $conversations->first();
        }
        if ($selected) {
            $messages = $selected->messages()->with(['sender:id,name,role', 'product:id,title,price,image'])->orderBy('id')->get();
            $selected->update(['admin_last_read_at' => now()]);
            // refresh unread count in list
            $conversations = $conversations->map(function ($c) use ($selected) {
                if ($c->id === $selected->id) $c->unread_count = 0;
                return $c;
            });
        }

        return view('pages.admin.chats.index', compact('conversations', 'selected', 'messages'));
    }

    public function fetch(Request $request, Conversation $conversation)
    {
        $this->authorize('view', $conversation);
        $afterId = (int) $request->query('after', 0);
        $messages = $conversation->messages()
            ->with(['sender:id,name,role', 'product:id,title,price,image'])
            ->when($afterId > 0, fn ($q) => $q->where('id', '>', $afterId))
            ->orderBy('id')
            ->get();

        $conversation->update(['admin_last_read_at' => now()]);

        $conversation->loadMissing('user:id,name,email');

        return response()->json([
            'conversation' => [
                'id' => $conversation->id,
                'name' => $conversation->user->name ?? 'User',
                'email' => $conversation->user->email ?? '',
                'admin_last_read_at' => optional($conversation->admin_last_read_at)->toIso8601String(),
                'user_last_read_at' => optional($conversation->user_last_read_at)->toIso8601String(),
            ],
            'messages' => $messages->map(fn ($m) => $this->serializeMessage($m, Auth::id(), $conversation)),
        ]);
    }

    public function store(Request $request, Conversation $conversation)
    {
        $this->authorize('respond', $conversation);
        $request->validate([
            'body' => ['nullable', 'string', 'max:2000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:4096'],
            'product_id' => ['nullable', 'integer', 'exists:products,id'],
        ]);

        $body = trim((string) $request->input('body'));
        $hasImage = $request->hasFile('image');
        $productId = $request->input('product_id') ? (int) $request->input('product_id') : null;
        if ($body === '' && ! $hasImage && ! $productId) {
            return response()->json(['message' => 'Pesan, gambar, atau produk wajib diisi.'], 422);
        }

        $imagePath = $hasImage ? $request->file('image')->store('chat-images', 'public') : null;

        $message = $conversation->messages()->create([
            'sender_id' => Auth::id(),
            'is_admin' => true,
            'body' => $body !== '' ? $body : null,
            'image_path' => $imagePath,
            'product_id' => $productId,
        ]);

        $preview = $body !== '' ? $body : ($hasImage ? 'Foto' : 'Produk');
        if ($productId && $body === '' && ! $hasImage) {
            $p = \App\Models\Product::select('id', 'title')->find($productId);
            $preview = 'Produk: ' . ($p->title ?? 'Produk');
        }
        $conversation->update([
            'last_message_at' => now(),
            'last_message_preview' => mb_substr($preview, 0, 255),
            'admin_last_read_at' => now(),
        ]);

        if ($conversation->user_id) {
            $notif = AppNotification::where('user_id', $conversation->user_id)
                ->where('target_role', 'user')
                ->where('type', 'chat')
                ->whereNull('read_at')
                ->where('data->conversation_id', $conversation->id)
                ->first();
            $notifData = [
                'user_id' => $conversation->user_id,
                'target_role' => 'user',
                'type' => 'chat',
                'title' => 'Pesan baru dari Admin',
                'message' => mb_substr($preview, 0, 200),
                'url' => route('user.chat.index'),
                'data' => ['conversation_id' => $conversation->id, 'sender_id' => Auth::id()],
                'read_at' => null,
            ];
            if ($notif) { $notif->update($notifData); } else { AppNotification::create($notifData); }
        }

        $message->load(['sender:id,name,role', 'product:id,title,price,image']);

        return response()->json([
            'message' => $this->serializeMessage($message, Auth::id(), $conversation),
        ], 201);
    }

    public function list(Request $request)
    {
        $conversations = Conversation::with(['user:id,name,email', 'latestMessage'])
            ->withCount(['messages as unread_count' => function ($q) {
                $q->where('is_admin', false)
                  ->where(function ($qq) {
                      $qq->whereNull('conversations.admin_last_read_at')
                         ->orWhereColumn('messages.created_at', '>', 'conversations.admin_last_read_at');
                  });
            }])
            ->orderByDesc('last_message_at')
            ->orderByDesc('id')
            ->get()
            ->map(function ($c) {
                $last = $c->latestMessage;
                $lastIsMine = $last ? (bool) $last->is_admin : false;
                $lastIsRead = $lastIsMine && $last && $c->user_last_read_at && $last->created_at && $last->created_at->lte($c->user_last_read_at);
                return [
                    'id' => $c->id,
                    'name' => $c->user->name ?? 'User',
                    'email' => $c->user->email ?? '',
                    'initial' => strtoupper(substr($c->user->name ?? 'U', 0, 1)),
                    'preview' => \Illuminate\Support\Str::limit($c->last_message_preview ?? 'Belum ada pesan', 45),
                    'time' => $c->last_message_at?->format('d/m H:i'),
                    'unread_count' => (int) ($c->unread_count ?? 0),
                    'last_is_mine' => $lastIsMine,
                    'last_is_read' => (bool) $lastIsRead,
                    'url' => route('admin.chats.index', ['conversation' => $c->id]),
                ];
            });

        return response()->json(['conversations' => $conversations]);
    }

    private function serializeMessage(Message $m, int $authId, ?Conversation $conversation = null): array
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
            $img = $p->getRawOriginal('image') ?? $p->image;
            if (is_array($img)) $img = $img[0] ?? null;
            if (is_string($img) && str_starts_with($img, '[')) { $d = json_decode($img, true); if (is_array($d)) $img = $d[0] ?? null; }
            $imgUrl = null;
            if (is_string($img) && $img !== '') {
                $img = ltrim($img, '/');
                $imgUrl = preg_match('/^https?:\/\//', $img) ? $img : (str_contains($img, '/') ? asset('storage/' . $img) : asset('storage/products/' . $img));
            }
            $product = [
                'id' => $p->id,
                'title' => $p->title,
                'price' => (int) $p->price,
                'price_formatted' => 'Rp ' . number_format((int) $p->price, 0, ',', '.'),
                'image_url' => $imgUrl,
                'url' => route('user.products.show', $p->id),
            ];
        }
        return [
            'id' => $m->id,
            'body' => $m->body,
            'image_url' => $m->image_url,
            'is_admin' => (bool) $m->is_admin,
            'is_mine' => $isMine,
            'is_read' => (bool) $isRead,
            'sender_name' => $m->is_admin ? 'Admin' : ($m->sender?->name ?? 'User'),
            'created_at' => $created?->format('H:i'),
            'created_at_iso' => $created?->toIso8601String(),
            'date_key' => $created?->format('Y-m-d'),
            'date_label' => $this->dateLabel($created),
            'product' => $product,
        ];
    }

    private function dateLabel($date): ?string
    {
        if (! $date) return null;
        $d = \Carbon\Carbon::parse($date)->startOfDay();
        $today = now()->startOfDay();
        if ($d->equalTo($today)) return 'Hari ini';
        if ($d->equalTo($today->copy()->subDay())) return 'Kemarin';
        return $d->translatedFormat('d F Y');
    }
}
