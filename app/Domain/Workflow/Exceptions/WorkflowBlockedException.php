<?php

declare(strict_types=1);

namespace App\Domain\Workflow\Exceptions;

use LogicException;

// Syarat bisnis dokumen belum terpenuhi; pesan ditampilkan ke pengguna lewat kunci terjemahan.
class WorkflowBlockedException extends LogicException
{
    /**
     * @param  array<string, string|int>  $replace
     */
    public function __construct(public readonly string $translationKey, public readonly array $replace = [])
    {
        parent::__construct($translationKey);
    }

    public function userMessage(): string
    {
        return __($this->translationKey, $this->replace);
    }
}
