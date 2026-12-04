<?php

namespace App\Support;

use App\Enums\Role;
use App\Models\Notification;
use App\Models\User;

class Notifier
{
    public static function to(?User $user, string $title, string $message, string $type = 'info', ?string $url = null): void
    {
        if (! $user) {
            return;
        }
        Notification::create(['user_id' => $user->id, 'title' => $title, 'message' => $message, 'type' => $type, 'url' => $url]);
    }

    public static function toAdmins(string $title, string $message, string $type = 'info', ?string $url = null): void
    {
        User::where('role', Role::Admin->value)->where('is_active', true)->get()
            ->each(fn (User $u) => self::to($u, $title, $message, $type, $url));
    }
}
