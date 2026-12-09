<?php

declare(strict_types=1);

namespace App\Domain\Attachments\Contracts;

use App\Domain\Attachments\Models\Attachment;
use Illuminate\Database\Eloquent\Relations\MorphMany;

// Model yang dapat memiliki lampiran; diimplementasikan bersama trait HasAttachments.
interface Attachable
{
    /**
     * @return MorphMany<Attachment, covariant \Illuminate\Database\Eloquent\Model>
     */
    public function attachments(): MorphMany;
}
