<?php

declare(strict_types=1);

namespace App\Domain\Attachments\Policies;

use App\Domain\Attachments\Models\Attachment;
use App\Domain\Users\Models\User;

// Hak atas lampiran mengikuti hak atas data induknya, termasuk pembatasan unit kerja (FR-UM-06).
class AttachmentPolicy
{
    public function view(User $actor, Attachment $attachment): bool
    {
        return $actor->can('view', $attachment->attachable);
    }

    public function delete(User $actor, Attachment $attachment): bool
    {
        return $actor->can('update', $attachment->attachable);
    }
}
