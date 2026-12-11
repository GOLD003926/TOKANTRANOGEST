<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\UserPreference;

final class PreferenceService
{
    public static function pourUtilisateur(int $userId): UserPreference
    {
        return UserPreference::query()->firstOrCreate(
            ["user_id" => $userId],
            ["langue" => "fr", "notifications" => true],
        );
    }

    public static function langue(int $userId): string
    {
        $langue = self::pourUtilisateur($userId)->langue;

        return in_array($langue, ["fr", "en"], true) ? $langue : "fr";
    }

    public static function notifications(int $userId): bool
    {
        return (bool) self::pourUtilisateur($userId)->notifications;
    }

    public static function enregistrer(int $userId, string $langue, bool $notifications): UserPreference
    {
        $preference = self::pourUtilisateur($userId);
        $preference->langue = in_array($langue, ["fr", "en"], true) ? $langue : "fr";
        $preference->notifications = $notifications;
        $preference->save();

        return $preference;
    }
}
