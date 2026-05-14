<?php

namespace App\Enums;

enum LoanStatus: string
{
    case Active = 'active';
    case Extended = 'extended';
    case Returned = 'returned';
    case Overdue = 'overdue';

    /**
     * Statuses that mean the book is currently in a member's hands (i.e. not available).
     *
     * @return array<int, self>
     */
    public static function onLoan(): array
    {
        return [self::Active, self::Extended, self::Overdue];
    }
}
