<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\AppNotification;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class ChatController extends Controller
{
    public function index(Request $request)
    {
        $conversation = $this->getOrCreateConversation();
        $messages = $conversation->messages()->with(['sender:id,name,role', 'product:id,title,price,image'])->orderBy('id')->get();
        $conversation->update(['user_last_read_at' => now()]);

        $askProduct = null;
        $productId = $request->query('product_id');
        if ($productId) {
            $askProduct = Product::select('id', 'title', 'price', 'image', 'slug')->find($productId);
        }

        return view('pages.user.chat.index', compact('conversation', 'messages', 'askProduct'));
    }

    public function fetch(Request $request)
    {
        $conversation = $this->getOrCreateConversation();
        $afterId = (int) $request->query('after', 0);

        $messages = $conversation->messages()
            ->with(['sender:id,name,role', 'product:id,title,price,image'])
            ->when($afterId > 0, fn ($q) => $q->where('id', '>', $afterId))
            ->orderBy('id')
            ->get();

        $conversation->update(['user_last_read_at' => now()]);

        return response()->json([
            'conversation' => [
                'admin_last_read_at' => optional($conversation->admin_last_read_at)->toIso8601String(),
                'user_last_read_at' => optional($conversation->user_last_read_at)->toIso8601String(),
            ],
            'messages' => $messages->map(fn ($m) => $this->serializeMessage($m, Auth::id(), $conversation)),
        ]);
    }

    public function store(Request $request)
    {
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

        $conversation = $this->getOrCreateConversation();
        $imagePath = $hasImage ? $request->file('image')->store('chat-images', 'public') : null;

        $message = $conversation->messages()->create([
            'sender_id' => Auth::id(),
            'is_admin' => false,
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
            'user_last_read_at' => now(),
        ]);

        $senderName = Auth::user()->name ?? 'User';
        $notif = AppNotification::where('target_role', 'admin')
            ->where('type', 'chat')
            ->where('read_at', null)
            ->where('data->conversation_id', $conversation->id)
            ->first();
        $notifData = [
            'user_id' => null,
            'target_role' => 'admin',
            'type' => 'chat',
            'title' => 'Pesan baru dari ' . $senderName,
            'message' => mb_substr($preview, 0, 200),
            'url' => route('admin.chats.index', ['conversation' => $conversation->id]),
            'data' => ['conversation_id' => $conversation->id, 'sender_id' => Auth::id()],
            'read_at' => null,
        ];
        if ($notif) { $notif->update($notifData); } else { AppNotification::create($notifData); }

        $message->load(['sender:id,name,role', 'product:id,title,price,image']);

        return response()->json([
            'message' => $this->serializeMessage($message, Auth::id(), $conversation),
        ], 201);
    }

    private function getOrCreateConversation(): Conversation
    {
        return Conversation::firstOrCreate(['user_id' => Auth::id()]);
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
            'sender_name' => $m->is_admin ? 'Admin' : ($m->sender?->name ?? 'You'),
            'created_at' => $created?->format('H:i'),
            'created_at_iso' => $created?->toIso8601String(),
            'date_key' => $created?->format('Y-m-d'),
            'date_label' => $this->dateLabel($created),
            'product' => $product,
        ];
    }

    public function unread(Request $request)
    {
        $conversation = Conversation::where('user_id', Auth::id())->first();
        if (! $conversation) {
            return response()->json(['unread' => 0]);
        }
        $unread = $conversation->messages()
            ->where('is_admin', true)
            ->when($conversation->user_last_read_at, fn ($q) => $q->where('created_at', '>', $conversation->user_last_read_at))
            ->count();
        return response()->json(['unread' => $unread]);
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
