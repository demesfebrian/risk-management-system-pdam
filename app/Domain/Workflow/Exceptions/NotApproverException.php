<?php

declare(strict_types=1);

namespace App\Domain\Workflow\Exceptions;

use LogicException;

class NotApproverException extends LogicException
{
    public function __construct()
    {
        parent::__construct('Pengguna bukan approver dokumen ini.');
    }
}
