<?php

declare(strict_types=1);

namespace App\Domain\MasterData\Actions;

use App\Domain\MasterData\Models\AppSetting;
use App\Domain\MasterData\Support\Branding;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

// OSR-09: simpan identitas organisasi. Warna kosong berarti kembali ke tema bawaan.
class UpdateBrandingAction
{
    public const string DISK = 'branding';

    public function execute(string $name, string $shortName, ?string $primaryColor, ?UploadedFile $logo = null, bool $removeLogo = false): void
    {
        DB::transaction(function () use ($name, $shortName, $primaryColor, $logo, $removeLogo): void {
            $this->put(Branding::NAME, $name);
            $this->put(Branding::SHORT_NAME, $shortName);
            $this->put(Branding::PRIMARY_COLOR, $primaryColor === null ? null : mb_strtoupper($primaryColor));

            if ($logo !== null) {
                $this->put(Branding::LOGO, $this->storeLogo($logo));
            } elseif ($removeLogo) {
                $this->deleteStoredLogo();
                $this->put(Branding::LOGO, null);
            }
        });
    }

    private function storeLogo(UploadedFile $logo): string
    {
        $disk = Storage::disk(self::DISK);
        $previous = AppSetting::valueOf(Branding::LOGO);

        // Nama acak agar URL berbeda tiap unggahan dan tidak ada nama file dari pengguna yang dipakai.
        $path = $disk->putFileAs('', $logo, Str::random(24).'.'.($logo->guessExtension() ?? 'png'));

        if ($previous !== null && $previous !== $path) {
            $disk->delete($previous);
        }

        return $path;
    }

    private function deleteStoredLogo(): void
    {
        $previous = AppSetting::valueOf(Branding::LOGO);

        if ($previous !== null) {
            Storage::disk(self::DISK)->delete($previous);
        }
    }

    private function put(string $key, ?string $value): void
    {
        $setting = AppSetting::query()->where('key', $key)->first();

        if ($value === null) {
            $setting?->delete();

            return;
        }

        $setting ??= new AppSetting(['key' => $key]);
        $setting->value = $value;
        $setting->save();
    }
}
