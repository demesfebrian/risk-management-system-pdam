<?php

declare(strict_types=1);

namespace App\Domain\Incidents\Exceptions;

use RuntimeException;

class IncidentHasOpenActionsException extends RuntimeException
{
}
