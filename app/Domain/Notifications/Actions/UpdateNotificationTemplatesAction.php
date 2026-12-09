<?php

declare(strict_types=1);

namespace App\Domain\Notifications\Actions;

use App\Domain\MasterData\Models\AppSetting;
use App\Domain\Notifications\Support\NotificationTemplateCatalog;
use App\Domain\Notifications\Support\NotificationText;

class UpdateNotificationTemplatesAction
{
    /**
     * Teks kosong atau sama dengan bawaan berarti kembali memakai bawaan.
     *
     * @param  array<string, string|null>  $texts
     */
    public function execute(array $texts): void
    {
        $overrides = [];

        foreach (NotificationTemplateCatalog::fields() as $field) {
            $text = trim((string) ($texts[$field] ?? ''));

            if ($text !== '' && $text !== __('notifications.'.$field)) {
                $overrides[$field] = $text;
            }
        }

        $setting = AppSetting::query()->firstOrNew(['key' => NotificationText::KEY]);
        $setting->value = json_encode($overrides, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}';
        $setting->save();
    }
}
