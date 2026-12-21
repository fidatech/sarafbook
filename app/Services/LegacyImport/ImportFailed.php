<?php

namespace App\Services\LegacyImport;

use RuntimeException;

class ImportFailed extends RuntimeException
{
    /** @param array<string,mixed> $report */
    public function __construct(string $message, public array $report = [])
    {
        parent::__construct($message);
    }
}
