<?php

namespace App\Services\Kms;

use DomainException;

/** Perubahan status / aksi tugas yang ditolak oleh aturan peran. */
class TaskTransitionException extends DomainException
{
    public function __construct(string $message, public readonly string $field = 'status')
    {
        parent::__construct($message);
    }
}
