<?php

declare(strict_types=1);

namespace App\Support\Files\Scanning;

use RuntimeException;

/**
 * The scanner gave no answer (unreachable, timed out or reported an error).
 * The file stays pending and is checked again later (SEC-08).
 */
final class ScannerUnavailable extends RuntimeException {}
