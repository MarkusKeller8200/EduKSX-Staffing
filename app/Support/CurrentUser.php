<?php

namespace App\Support;

use App\Models\User;
use EduKSX\Core\Data\Actor;
use Illuminate\Support\Facades\Auth;

/** Handelnde Person der Anfrage. */
final class CurrentUser
{
    public static function get(): ?User
    {
        $user = Auth::user();

        return $user instanceof User ? $user : null;
    }

    public static function require(): User
    {
        return self::get() ?? abort(401);
    }

    public static function id(): ?string
    {
        return self::get()?->id;
    }

    public static function actor(): ?Actor
    {
        $id = self::id();

        return $id !== null ? new Actor('user', $id) : (app()->runningInConsole() ? Actor::console() : null);
    }
}
