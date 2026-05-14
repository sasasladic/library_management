<?php

namespace App\Services;

use App\Enums\LoanStatus;
use App\Exceptions\DomainException;

/**
 * Encodes the allowed transitions of the loan lifecycle.
 *
 *   Active   -> Extended | Returned | Overdue
 *   Extended -> Returned | Overdue
 *   Overdue  -> Returned          (member returns a late book)
 *   Returned -> (terminal)
 */
class LoanStateMachine
{
    /**
     * Allowed transitions, keyed by the current state value.
     *
     * @var array<string, list<LoanStatus>>
     */
    private const TRANSITIONS = [
        'active' => [LoanStatus::Extended, LoanStatus::Returned, LoanStatus::Overdue],
        'extended' => [LoanStatus::Returned, LoanStatus::Overdue],
        'overdue' => [LoanStatus::Returned],
        'returned' => [],
    ];

    public function assertCanTransition(LoanStatus $from, LoanStatus $to): void
    {
        $allowed = self::TRANSITIONS[$from->value] ?? [];

        if (! in_array($to, $allowed, true)) {
            throw new DomainException(
                "Cannot transition loan from '{$from->value}' to '{$to->value}'.",
                409,
            );
        }
    }
}
