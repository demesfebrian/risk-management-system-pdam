<?php

declare(strict_types=1);

namespace App\Domain\Attachments\Exceptions;

use InvalidArgumentException;

class InvalidAttachmentContentException extends InvalidArgumentException
{
    public function __construct(public readonly string $extension, public readonly string $contentType)
    {
        parent::__construct("Isi file ({$contentType}) tidak sesuai dengan ekstensi .{$extension}.");
    }
}
