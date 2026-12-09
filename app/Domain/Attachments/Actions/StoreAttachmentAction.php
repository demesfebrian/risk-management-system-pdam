<?php

declare(strict_types=1);

namespace App\Domain\Attachments\Actions;

use App\Domain\Attachments\Exceptions\InvalidAttachmentContentException;
use App\Domain\Attachments\Models\Attachment;
use App\Domain\Users\Models\User;
use finfo;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use LogicException;
use Throwable;

// FR-RR-06. Validasi tipe dan ukuran ada di lapisan UI; di sini hanya penjaga terakhir yang sama.
class StoreAttachmentAction
{
    public function execute(Model $owner, UploadedFile $file, User $uploader): Attachment
    {
        if (! method_exists($owner, 'attachments')) {
            throw new LogicException($owner::class.' tidak mendukung lampiran.');
        }

        $extension = strtolower($file->getClientOriginalExtension());
        if (! in_array($extension, config('rms.attachments.extensions'), true)
            || $file->getSize() > config('rms.attachments.max_kilobytes') * 1024) {
            throw new InvalidArgumentException('Tipe atau ukuran lampiran tidak diizinkan.');
        }

        // Isi file harus cocok dengan ekstensinya, misalnya skrip yang diberi nama .pdf ditolak.
        $contentType = self::detectContentType($file);
        if (! in_array($contentType, config('rms.attachments.content_types.'.$extension, []), true)) {
            throw new InvalidAttachmentContentException($extension, $contentType);
        }

        if ($owner->attachments()->count() >= config('rms.attachments.max_per_record')) {
            throw new LogicException('Jumlah lampiran sudah mencapai batas.');
        }

        $disk = config('rms.attachments.disk');
        // Nama file di disk acak, sehingga nama asli dari pengguna tidak pernah dipakai sebagai path.
        $path = $file->storeAs($owner->getMorphClass().'/'.$owner->getKey(), Str::uuid7()->toString().'.'.$extension, $disk);

        if ($path === false) {
            throw new LogicException('Lampiran gagal disimpan.');
        }

        try {
            return DB::transaction(fn (): Attachment => $owner->attachments()->create([
                'original_name' => Str::limit(self::cleanName($file->getClientOriginalName()), 255, ''),
                'disk' => $disk,
                'path' => $path,
                'mime_type' => $contentType,
                'size' => (int) $file->getSize(),
                'sha256' => (string) hash_file('sha256', $file->getRealPath()),
                'uploaded_by' => $uploader->id,
            ]));
        } catch (Throwable $exception) {
            Storage::disk($disk)->delete($path);

            throw $exception;
        }
    }

    private static function detectContentType(UploadedFile $file): string
    {
        $path = $file->getRealPath();
        $detected = $path !== false ? (new finfo(FILEINFO_MIME_TYPE))->file($path) : false;

        return Str::limit($detected !== false ? $detected : 'application/octet-stream', 100, '');
    }

    // Karakter kontrol dan pemisah path dibuang agar aman ditampilkan dan dipakai di header unduhan.
    private static function cleanName(string $name): string
    {
        $clean = trim((string) preg_replace('/[\x00-\x1F\x7F\/\\\\]+/u', '_', $name));

        return $clean !== '' ? $clean : 'lampiran';
    }
}
