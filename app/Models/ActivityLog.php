<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** What a member of staff did in the admin panel. */
class ActivityLog extends Model
{
    protected $fillable = ['user_id', 'name', 'text', 'ip'];

    public static function record(string $text): void
    {
        static::create(['user_id' => auth()->id(), 'name' => auth()->user()->name ?? 'System', 'text' => mb_substr($text, 0, 500), 'ip' => request()->ip()]);
    }
}
