<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\BranchChat;
use App\Models\Product;
use App\Models\User;
use App\Services\BranchChatUnread;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class BranchChatController extends Controller
{
    public function index(Request $request)
    {
        $branch = $this->activeBranch($request);

        return view('branch-chat.index', [
            'branch' => $branch,
            'branches' => $this->branches()->whereKeyNot($branch->id)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function conversations(Request $request)
    {
        $branch = $this->activeBranch($request);
        $query = BranchChat::query()->whereHas('branches', fn ($query) => $query->whereKey($branch->id));
        $existingKeys = (clone $query)->whereNotNull('direct_key')->pluck('direct_key')->flip();
        $branchIds = $this->branches()->whereKeyNot($branch->id)->orderBy('id')->pluck('id');
        foreach ($branchIds as $otherId) {
            $pair = [min($branch->id, $otherId), max($branch->id, $otherId)];
            $key = implode(':', $pair);
            if (!isset($existingKeys[$key])) {
                DB::transaction(function () use ($key, $pair) {
                    $chat = BranchChat::createOrFirst(['direct_key' => $key]);
                    if ($chat->wasRecentlyCreated) {
                        $chat->branches()->attach($pair);
                    }
                }, 3);
            }
        }

        $latest = DB::table('branch_chat_messages')->whereColumn('branch_chat_id', 'branch_chats.id')
            ->orderByDesc('id')->limit(1);
        $chats = $query->select('branch_chats.*')->addSelect([
            'last_message_id' => (clone $latest)->select('id'),
            'last_body' => (clone $latest)->select('body'),
            'last_message_at' => (clone $latest)->select('created_at'),
        ])
            ->with('branches:id,name')
            ->orderByDesc('last_message_id')->orderByDesc('id')->get();

        $unread = BranchChatUnread::messages($request->user()->id, $branch->id)
            ->groupBy('message.branch_chat_id')
            ->selectRaw('message.branch_chat_id, COUNT(*) as unread_count')
            ->pluck('unread_count', 'branch_chat_id');

        return response()->json($chats->map(function (BranchChat $chat) use ($branch, $unread) {
            $lastMessageAt = $chat->last_message_at ? Carbon::parse($chat->last_message_at) : null;

            return [
                'id' => $chat->id,
                'name' => $chat->name ?? $chat->branches->firstWhere('id', '!=', $branch->id)?->name ?? 'Private chat',
                'kind' => $chat->direct_key === null ? 'Group' : 'Private',
                'members' => $chat->branches->pluck('name')->values(),
                'unread_count' => (int) ($unread[$chat->id] ?? 0),
                'preview' => $chat->last_message_id ? Str::limit($chat->last_body ?? 'Shared a product', 120) : null,
                'last_message_at' => $lastMessageAt?->toIso8601String(),
                'last_message_time' => match (true) {
                    $lastMessageAt === null => null,
                    $lastMessageAt->isToday() => $lastMessageAt->format('g:i a'),
                    $lastMessageAt->isYesterday() => 'Yesterday',
                    default => $lastMessageAt->format('d/m/Y'),
                },
            ];
        }));
    }

    public function store(Request $request)
    {
        $branch = $this->activeBranch($request);
        $data = $request->validate([
            'kind' => ['sometimes', Rule::in(['group'])],
            'name' => ['required', 'string', 'max:100'],
            'branches' => ['required', 'array', 'min:1', 'max:25'],
            'branches.*' => ['required', 'integer', 'distinct', Rule::notIn([$branch->id])],
        ]);
        $branchIds = array_map('intval', array_values($data['branches']));
        if ($this->branches()->whereIn('id', $branchIds)->count() !== count($branchIds)) {
            return response()->json(['message' => 'Select active branches.'], 422);
        }

        $branchIds[] = $branch->id;
        sort($branchIds, SORT_NUMERIC);
        $chat = DB::transaction(function () use ($data, $branchIds) {
            $chat = BranchChat::create(['name' => $data['name']]);
            $chat->branches()->attach($branchIds);

            return $chat;
        });

        return response()->json(['id' => $chat->id], 201);
    }

    public function read(Request $request, int $chat)
    {
        $branch = $this->activeBranch($request);
        $this->memberChat($chat, $branch->id);
        $data = $request->validate(['through' => 'required|integer|min:1']);
        $through = (int) $data['through'];
        abort_unless(DB::table('branch_chat_messages')->where('branch_chat_id', $chat)->where('id', $through)->exists(), 404);

        $receipt = [
            'branch_chat_id' => $chat,
            'branch_id' => $branch->id,
            'user_id' => $request->user()->id,
        ];
        DB::table('branch_chat_reads')->insertOrIgnore($receipt + ['last_message_id' => $through]);
        DB::table('branch_chat_reads')->where($receipt)->where('last_message_id', '<', $through)
            ->update(['last_message_id' => $through]);

        return response()->json([
            'read' => true,
            'unread_count' => BranchChatUnread::messages($request->user()->id, $branch->id)->count(),
        ]);
    }

    private function messageReaders(int $chat, int $branchId, int $senderId)
    {
        // Cap the receipt at the latest message authored by this user that the reader has seen.
        $lastSentRead = DB::table('branch_chat_messages as sent')
            ->whereColumn('sent.branch_chat_id', 'receipt.branch_chat_id')
            ->where('sent.branch_id', $branchId)->where('sent.user_id', $senderId)
            ->whereColumn('sent.id', '<=', 'receipt.last_message_id')
            ->selectRaw('MAX(sent.id)');
        $readers = DB::table('branch_chat_reads as receipt')
            ->join('branch_chat_members as member', function ($join) {
                $join->on('member.branch_chat_id', '=', 'receipt.branch_chat_id')
                    ->on('member.branch_id', '=', 'receipt.branch_id');
            })
            ->leftJoin('users as branch', 'branch.id', '=', 'receipt.branch_id')
            ->where('receipt.branch_chat_id', $chat)
            ->where('receipt.branch_id', '!=', $branchId)
            ->select('receipt.branch_id', 'branch.name')->selectSub($lastSentRead, 'read_through');

        return DB::query()->fromSub($readers, 'readers')
            ->whereNotNull('read_through')
            ->groupBy('branch_id', 'name')
            ->orderBy('name')
            ->orderBy('branch_id')
            ->get(['branch_id', 'name', DB::raw('MAX(read_through) as read_through')]);
    }

    public function messages(Request $request, int $chat)
    {
        $branch = $this->activeBranch($request);
        $conversation = $this->memberChat($chat, $branch->id);
        $senderId = (int) $request->user()->id;
        $data = $request->validate([
            'before' => 'nullable|integer|min:1|prohibits:after',
            'after' => 'nullable|integer|min:0',
        ]);
        $after = $data['after'] ?? null;
        $before = $data['before'] ?? null;
        $rows = DB::table('branch_chat_messages as m')
            ->leftJoin('users as branch', 'branch.id', '=', 'm.branch_id')
            ->leftJoin('users as sender', 'sender.id', '=', 'm.user_id')
            ->where('m.branch_chat_id', $chat)
            ->when($before !== null, fn ($query) => $query->where('m.id', '<', $before))
            ->when($after !== null, fn ($query) => $query->where('m.id', '>', $after))
            ->orderBy('m.id', $after === null ? 'desc' : 'asc')->limit(51)
            ->get(['m.id', 'm.branch_id', 'm.user_id', 'm.body', 'm.product', 'm.created_at', 'branch.name as branch_name', 'sender.name as sender_name']);
        $messages = $rows->take(50);
        if ($after === null) {
            $messages = $messages->reverse();
        }

        $receipts = DB::table('branch_chat_members as member')
            ->leftJoin('users as branch', 'branch.id', '=', 'member.branch_id')
            ->leftJoin('branch_chat_reads as receipt', function ($join) {
                $join->on('receipt.branch_chat_id', '=', 'member.branch_chat_id')
                    ->on('receipt.branch_id', '=', 'member.branch_id');
            })
            ->where('member.branch_chat_id', $chat)
            ->where('member.branch_id', '!=', $branch->id)
            ->groupBy('member.branch_id', 'branch.name')
            ->orderBy('branch.name')
            ->get(['member.branch_id', 'branch.name', DB::raw('COALESCE(MAX(receipt.last_message_id), 0) as read_through')])
            ->map(fn ($receipt) => [
                'branch_id' => (int) $receipt->branch_id,
                'name' => $receipt->name ?? 'Branch #' . $receipt->branch_id,
                'read_through' => (int) $receipt->read_through,
            ]);

        return response()->json([
            'messages' => $messages->map(function ($message) use ($branch, $conversation, $senderId) {
                $message->mine = (int) $message->branch_id === (int) $branch->id;
                $message->show_readers = $conversation->direct_key === null && $message->mine && (int) $message->user_id === $senderId;
                unset($message->user_id);
                $message->product = $message->product === null ? null : json_decode($message->product, true);
                $message->branch_name ??= 'Branch';
                $message->sender_name ??= 'User';
                return $message;
            })->values(),
            'more' => $rows->count() > 50,
            'receipts' => $receipts,
            'readers' => $conversation->direct_key === null ? $this->messageReaders($chat, $branch->id, $senderId) : [],
        ]);
    }

    public function send(Request $request, int $chat)
    {
        $branch = $this->activeBranch($request);
        $conversation = $this->memberChat($chat, $branch->id);
        $data = $request->validate([
            'body' => 'nullable|required_without:product_id|string|max:2000',
            'product_id' => 'nullable|required_without:body|integer|min:1',
        ]);

        $product = null;
        if (!empty($data['product_id'])) {
            $item = Product::where('branch_id', $branch->id)->where('isDeleted', 0)
                ->withSum('variants', 'qty')->findOrFail($data['product_id']);
            $product = [
                'name' => $item->name,
                'sku' => $item->SKU,
                'quantity' => (float) ($item->variants_sum_qty ?? $item->quantity),
            ];
        }

        DB::transaction(function () use ($request, $conversation, $branch, $data, $product) {
            $conversation = BranchChat::whereKey($conversation->id)->lockForUpdate()->firstOrFail();
            $sender = $request->user();
            $body = $data['body'] ?? null;
            DB::table('branch_chat_messages')->insert([
                'branch_chat_id' => $conversation->id,
                'branch_id' => $branch->id,
                'user_id' => $sender->id,
                'body' => $body,
                'product' => $product === null ? null : json_encode($product, JSON_THROW_ON_ERROR),
                'created_at' => now(),
            ]);
            $conversation->touch();

            $targets = $conversation->branches()->whereKeyNot($branch->id)->pluck('users.id');
            $recipients = User::where('isDeleted', 0)->whereKeyNot($sender->id)
                ->where(function ($query) use ($targets) {
                    $query->whereIn('id', $targets)->orWhere(fn ($staff) => $staff->where('role', 'staff')->whereIn('branch_id', $targets));
                })->get(['id', 'branch_id', 'role']);

            $title = Str::limit($conversation->name ?? ('Message from ' . $branch->name), 120);
            $summary = Str::limit($branch->name . ': ' . ($body ?? $product['name']), 180);
            $link = route('branch-chat.index', ['chat' => $conversation->id], false);
            foreach ($recipients as $recipient) {
                $receivingBranch = $recipient->role === 'staff' ? $recipient->branch_id : $recipient->id;
                NotificationService::notify($recipient->id, (int) $receivingBranch, 'branch_chat', $title, $summary, $link);
            }
        });

        return response()->json(['sent' => true], 201);
    }

    public function products(Request $request)
    {
        $branch = $this->activeBranch($request);
        $data = $request->validate(['search' => 'required|string|min:2|max:100']);
        $search = '%' . $data['search'] . '%';

        return response()->json(Product::where('branch_id', $branch->id)->where('isDeleted', 0)
            ->where(fn ($query) => $query->where('name', 'like', $search)->orWhere('SKU', 'like', $search))
            ->orderBy('name')->limit(15)->get(['id', 'name', 'SKU'])->map(fn ($product) => [
                'id' => $product->id,
                'name' => $product->name,
                'sku' => $product->SKU,
            ]));
    }

    private function branches()
    {
        return User::whereIn('role', ['admin', 'sub-admin'])->where('isDeleted', 0);
    }

    private function activeBranch(Request $request): User
    {
        $branchId = BranchChatUnread::branchId($request->user());
        abort_unless($branchId, 403);

        return $this->branches()->find($branchId, ['id', 'name']) ?? abort(403);
    }

    private function memberChat(int $chat, int $branchId): BranchChat
    {
        return BranchChat::whereHas('branches', fn ($query) => $query->whereKey($branchId))->findOrFail($chat);
    }
}
