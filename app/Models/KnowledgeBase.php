<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KnowledgeBase extends Model
{
    protected $fillable = ['user_id', 'title', 'content', 'type'];

    public function scopeForUser($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }
}
