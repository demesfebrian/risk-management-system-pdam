<?php

declare(strict_types=1);

namespace App\Domain\Attachments\Actions;

use App\Domain\Attachments\Models\Attachment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class DeleteAttachmentAction
{
    public function execute(Attachment $attachment): void
    {
        DB::transaction(function () use ($attachment): void {
            $attachment->delete();

            // File fisik dihapus setelah commit agar tidak hilang bila transaksi dibatalkan.
            DB::afterCommit(fn () => Storage::disk($attachment->disk)->delete($attachment->path));
        });
    }
}
