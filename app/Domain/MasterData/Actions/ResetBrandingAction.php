<?php

declare(strict_types=1);

namespace App\Domain\MasterData\Actions;

use App\Domain\MasterData\Models\AppSetting;
use App\Domain\MasterData\Support\Branding;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

// OSR-09: kembali ke identitas bawaan dari config/rms.php.
class ResetBrandingAction
{
    public function execute(): void
    {
        DB::transaction(function (): void {
            $logo = AppSetting::valueOf(Branding::LOGO);

            AppSetting::query()->whereIn('key', Branding::KEYS)->get()->each->delete();

            if ($logo !== null) {
                Storage::disk(UpdateBrandingAction::DISK)->delete($logo);
            }
        });
    }
}
