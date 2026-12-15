<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\FormatsChatMessages;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreChatMessageRequest;
use App\Models\AppNotification;
use App\Models\Conversation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ChatController extends Controller
{
    use FormatsChatMessages;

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
            if ($selected) {
                $this->authorize('view', $selected);
            }
        }
        if (! $selected && $conversations->isNotEmpty()) {
            $selected = $conversations->first();
        }
        if ($selected) {
            $this->authorize('view', $selected);
            $messages = $selected->messages()->with(['sender:id,name,role', 'product:id,title,price,image'])->orderBy('id')->get();
            $selected->update(['admin_last_read_at' => now()]);
            // refresh unread count in list
            $conversations = $conversations->map(function ($c) use ($selected) {
                if ($c->id === $selected->id) {
                    $c->unread_count = 0;
                }

                return $c;
            });
        }

        return view('pages.admin.chats.index', compact('conversations', 'selected', 'messages'));
    }

    public function fetch(Request $request, Conversation $conversation)
    {
        $this->authorize('view', $conversation);
        $afterId = (int) $request->query('after', '0');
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
            'messages' => $messages->map(fn ($m) => $this->serializeChatMessage($m, Auth::id(), $conversation)),
        ]);
    }

    public function store(StoreChatMessageRequest $request, Conversation $conversation)
    {
        $this->authorize('respond', $conversation);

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
            $preview = 'Produk: '.($p->title ?? 'Produk');
        }
        $conversation->update([
            'last_message_at' => now(),
            'last_message_preview' => mb_substr($preview, 0, 255),
            'admin_last_read_at' => now(),
        ]);

        if ($conversation->user_id) {
            AppNotification::upsertUnreadChat($conversation->id, 'user', $conversation->user_id, [
                'title' => 'Pesan baru dari Admin',
                'message' => mb_substr($preview, 0, 200),
                'url' => route('user.chat.index', [], false),
                'data' => ['sender_id' => Auth::id()],
            ]);
        }

        $message->load(['sender:id,name,role', 'product:id,title,price,image']);

        return response()->json([
            'message' => $this->serializeChatMessage($message, Auth::id(), $conversation),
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
                $lastIsRead = $lastIsMine && $c->user_last_read_at && $last->created_at && $last->created_at->lte($c->user_last_read_at);

                return [
                    'id' => $c->id,
                    'name' => $c->user->name ?? 'User',
                    'email' => $c->user->email ?? '',
                    'initial' => strtoupper(substr($c->user->name ?? 'U', 0, 1)),
                    'preview' => \Illuminate\Support\Str::limit($c->last_message_preview ?? 'Belum ada pesan', 45),
                    'time' => $this->formatConversationTime($c->last_message_at),
                    'unread_count' => (int) ($c->unread_count ?? 0),
                    'last_is_mine' => $lastIsMine,
                    'last_is_read' => (bool) $lastIsRead,
                    'url' => route('admin.chats.index', ['conversation' => $c->id]),
                ];
            });

        return response()->json(['conversations' => $conversations]);
    }

    private function formatConversationTime($date): string
    {
        if (! $date) {
            return '';
        }
        $date = $date->copy()->timezone(config('app.timezone'));
        if ($date->isToday()) {
            return 'Today';
        }
        if ($date->isYesterday()) {
            return 'Yesterday';
        }

        return $date->format('d/m/Y');
    }
}
