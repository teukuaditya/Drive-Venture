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
        $messages = $conversation->messages()->with('sender:id,name,role')->orderBy('id')->get();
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
            ->with('sender:id,name,role')
            ->when($afterId > 0, fn ($q) => $q->where('id', '>', $afterId))
            ->orderBy('id')
            ->get();

        $conversation->update(['user_last_read_at' => now()]);

        return response()->json([
            'messages' => $messages->map(fn ($m) => $this->serializeMessage($m, Auth::id())),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'body' => ['nullable', 'string', 'max:2000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:4096'],
        ]);

        $body = trim((string) $request->input('body'));
        $hasImage = $request->hasFile('image');
        if ($body === '' && ! $hasImage) {
            return response()->json(['message' => 'Pesan atau gambar wajib diisi.'], 422);
        }

        $conversation = $this->getOrCreateConversation();
        $imagePath = $hasImage ? $request->file('image')->store('chat-images', 'public') : null;

        $message = $conversation->messages()->create([
            'sender_id' => Auth::id(),
            'is_admin' => false,
            'body' => $body !== '' ? $body : null,
            'image_path' => $imagePath,
        ]);

        $preview = $body !== '' ? $body : '[Gambar]';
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

        $message->load('sender:id,name,role');

        return response()->json([
            'message' => $this->serializeMessage($message, Auth::id()),
        ], 201);
    }

    private function getOrCreateConversation(): Conversation
    {
        return Conversation::firstOrCreate(['user_id' => Auth::id()]);
    }

    private function serializeMessage(Message $m, int $authId): array
    {
        $created = $m->created_at;
        return [
            'id' => $m->id,
            'body' => $m->body,
            'image_url' => $m->image_url,
            'is_admin' => (bool) $m->is_admin,
            'is_mine' => (int) $m->sender_id === $authId,
            'sender_name' => $m->is_admin ? 'Admin' : ($m->sender?->name ?? 'You'),
            'created_at' => $created?->format('H:i'),
            'date_key' => $created?->format('Y-m-d'),
            'date_label' => $this->dateLabel($created),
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
