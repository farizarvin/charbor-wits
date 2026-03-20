<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BotSetting extends Model
{
    protected $fillable = ['user_id', 'key', 'value'];

    public function scopeForUser($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Get a setting value for a specific user.
     */
    public static function getForUser(int $userId, string $key, ?string $default = null): ?string
    {
        return static::forUser($userId)->where('key', $key)->value('value') ?? $default;
    }

    /**
     * Set a setting value for a specific user.
     */
    public static function setForUser(int $userId, string $key, string $value): void
    {
        static::updateOrCreate(
            ['user_id' => $userId, 'key' => $key],
            ['value' => $value]
        );
    }
}
