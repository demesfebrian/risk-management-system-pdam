<?php

declare(strict_types=1);

namespace App\Domain\Users\Actions;

use App\Domain\Users\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

// Foto profil diganti atau dihapus oleh pemilik akun sendiri; null pada $photo berarti hapus.
class UpdateAvatarAction
{
    public const string DISK = 'avatars';

    public function execute(User $user, ?UploadedFile $photo): void
    {
        $disk = Storage::disk(self::DISK);
        $previous = $user->avatar_path;

        // Nama acak agar URL berubah tiap unggahan (cache browser) dan nama file pengguna tidak dipakai.
        $user->avatar_path = $photo === null
            ? null
            : $disk->putFileAs('', $photo, Str::random(24).'.'.($photo->guessExtension() ?? 'png'));
        $user->save();

        if ($previous !== null && $previous !== $user->avatar_path) {
            $disk->delete($previous);
        }
    }
}
