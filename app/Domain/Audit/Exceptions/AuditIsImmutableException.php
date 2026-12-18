<?php

declare(strict_types=1);

namespace App\Domain\Audit\Exceptions;

use RuntimeException;

final class AuditIsImmutableException extends RuntimeException {}
