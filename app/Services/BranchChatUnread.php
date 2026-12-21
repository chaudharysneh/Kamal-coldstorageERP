<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class BranchChatUnread
{
    public static function branchId(User $user): ?int
    {
        if ((int) $user->isDeleted !== 0) {
            return null;
        }

        return match ($user->role) {
            'admin' => (int) (session('selectedSubAdminId') ?: $user->id),
            'sub-admin' => (int) $user->id,
            'staff' => $user->branch_id ? (int) $user->branch_id : null,
            default => null,
        };
    }

    public static function messages(int $userId, int $branchId)
    {
        return DB::table('branch_chat_messages as message')
            ->join('branch_chat_members as member', 'member.branch_chat_id', '=', 'message.branch_chat_id')
            ->leftJoin('branch_chat_reads as receipt', function ($join) use ($userId) {
                $join->on('receipt.branch_chat_id', '=', 'member.branch_chat_id')
                    ->on('receipt.branch_id', '=', 'member.branch_id')
                    ->where('receipt.user_id', $userId);
            })
            ->where('member.branch_id', $branchId)
            ->where('message.branch_id', '!=', $branchId)
            ->whereRaw('message.id > COALESCE(receipt.last_message_id, 0)');
    }
}
