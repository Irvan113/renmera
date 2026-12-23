<?php

namespace App\Exceptions;

use App\Models\Rental;
use RuntimeException;

/**
 * Perubahan booking ditolak karena stok alatnya sudah dipakai booking lain.
 * Dilempar di dalam transaksi, lalu dilaporkan setelah transaksinya dibatalkan.
 */
class BookingConflictException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly string $source,
        public readonly string $field,
        public readonly Rental $rental,
        public readonly mixed $start,
        public readonly mixed $end,
    ) {
        parent::__construct($message);
    }
}
