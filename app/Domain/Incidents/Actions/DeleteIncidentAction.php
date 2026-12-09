<?php

declare(strict_types=1);

namespace App\Domain\Incidents\Actions;

use App\Domain\Attachments\Actions\DeleteAttachmentAction;
use App\Domain\Attachments\Models\Attachment;
use App\Domain\Incidents\Models\Incident;
use Illuminate\Support\Facades\DB;
use LogicException;

// Laporan yang pernah diajukan menjadi bagian dari jejak persetujuan sehingga tidak dapat dihapus.
class DeleteIncidentAction
{
    public function __construct(private readonly DeleteAttachmentAction $deleteAttachment)
    {
    }

    public function execute(Incident $incident): void
    {
        if (! $incident->status->isEditable() || $incident->hasWorkflowHistory()) {
            throw new LogicException("Insiden {$incident->code} sudah pernah diajukan sehingga tidak dapat dihapus.");
        }

        DB::transaction(function () use ($incident): void {
            $incident->attachments()->get()->each(fn (Attachment $attachment) => $this->deleteAttachment->execute($attachment));
            $incident->delete();
        });
    }
}
