<?php

declare(strict_types=1);

namespace App\Domain\MasterData\Support;

use App\Domain\MasterData\Data\BrandingSettings;
use App\Domain\MasterData\Models\AppSetting;

// OSR-09: identitas organisasi dari database; config/rms.php hanya nilai bawaan sebelum Risk Admin mengaturnya.
final class Branding
{
    public const string NAME = 'organization.name';

    public const string SHORT_NAME = 'organization.short_name';

    public const string PRIMARY_COLOR = 'branding.primary_color';

    public const string LOGO = 'branding.logo';

    public const array KEYS = [self::NAME, self::SHORT_NAME, self::PRIMARY_COLOR, self::LOGO];

    public static function current(): BrandingSettings
    {
        $settings = AppSetting::query()->whereIn('key', self::KEYS)->get()->keyBy('key');
        $value = fn (string $key): ?string => filled($settings->get($key)?->value) ? $settings->get($key)->value : null;

        return new BrandingSettings(
            name: $value(self::NAME) ?? (string) config('rms.organization.name'),
            shortName: $value(self::SHORT_NAME) ?? (string) config('rms.organization.short_name'),
            primaryColor: $value(self::PRIMARY_COLOR),
            logoPath: $value(self::LOGO),
            logoVersion: (int) $settings->get(self::LOGO)?->updated_at?->timestamp,
        );
    }
}
