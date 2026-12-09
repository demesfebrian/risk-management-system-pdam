<?php

declare(strict_types=1);

namespace App\Domain\Treatments\Actions;

use App\Domain\Attachments\Actions\DeleteAttachmentAction;
use App\Domain\Attachments\Models\Attachment;
use App\Domain\Treatments\Models\TreatmentProgressUpdate;
use Illuminate\Support\Facades\DB;
use LogicException;

class DeleteProgressUpdateAction
{
    public function __construct(private readonly DeleteAttachmentAction $deleteAttachment)
    {
    }

    public function execute(TreatmentProgressUpdate $update): void
    {
        if (! $update->status->isEditable() || $update->hasWorkflowHistory()) {
            throw new LogicException('Update progres yang sudah pernah diajukan tidak dapat dihapus.');
        }

        DB::transaction(function () use ($update): void {
            $update->attachments()->get()->each(fn (Attachment $attachment) => $this->deleteAttachment->execute($attachment));
            $update->delete();
        });
    }
}
