<?php

declare(strict_types=1);

namespace App\Domain\Notifications\Support;

use App\Domain\MasterData\Models\AppSetting;

// FR-NT-02: memakai templat buatan Risk Admin bila ada, selain itu teks bawaan di lang/notifications.
final class NotificationText
{
    public const string KEY = 'notifications.templates';

    /**
     * @param  array<string, scalar|null>  $replace
     */
    public static function make(string $field, array $replace = []): string
    {
        $override = self::overrides()[$field] ?? null;

        if ($override === null) {
            return __('notifications.'.$field, $replace);
        }

        $pairs = [];
        foreach ($replace as $name => $value) {
            $pairs[':'.$name] = (string) $value;
        }

        return strtr($override, $pairs);
    }

    /**
     * @return array<string, string>
     */
    public static function overrides(): array
    {
        $decoded = json_decode((string) AppSetting::valueOf(self::KEY), true);
        $overrides = [];

        foreach (is_array($decoded) ? $decoded : [] as $field => $text) {
            if (is_string($field) && is_string($text) && trim($text) !== '' && in_array($field, NotificationTemplateCatalog::fields(), true)) {
                $overrides[$field] = $text;
            }
        }

        return $overrides;
    }
}
