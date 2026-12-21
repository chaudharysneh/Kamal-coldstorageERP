<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BranchChat extends Model
{
    protected $fillable = ['name', 'direct_key'];

    public function branches()
    {
        return $this->belongsToMany(User::class, 'branch_chat_members', 'branch_chat_id', 'branch_id');
    }
}
