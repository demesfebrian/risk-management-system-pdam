<?php

declare(strict_types=1);

namespace App\Domain\Workflow\Exceptions;

use LogicException;

// BR-06: maker tidak boleh menyetujui, mengembalikan, atau menolak data yang ia buat atau ajukan sendiri.
class SelfApprovalException extends LogicException
{
    public function __construct()
    {
        parent::__construct('Maker tidak dapat memproses persetujuan atas data yang ia buat atau ajukan sendiri.');
    }
}
