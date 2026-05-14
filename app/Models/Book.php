<?php

namespace App\Models;

use App\Enums\LoanStatus;
use Database\Factories\BookFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['title', 'isbn'])]
class Book extends Model
{
    /** @use HasFactory<BookFactory> */
    use HasFactory;

    /**
     * @return HasMany<Loan, $this>
     */
    public function loans(): HasMany
    {
        return $this->hasMany(Loan::class);
    }

    /**
     * Convenience relation returning the loan that currently holds this book, if any.
     *
     * @return HasOne<Loan, $this>
     */
    public function activeLoan(): HasOne
    {
        return $this->hasOne(Loan::class)
            ->whereIn('status', LoanStatus::onLoan())
            ->latestOfMany('id');
    }

    /**
     * Attach an `active_loan_exists` boolean to each row via a single subquery,
     * so a list of N books computes availability in 1 query instead of N+1.
     *
     * @param  Builder<self>  $query
     */
    public function scopeWithActiveLoanFlag(Builder $query): void
    {
        $query->withExists([
            'activeLoan as active_loan_exists' => fn ($q) => $q->whereIn('status', LoanStatus::onLoan()),
        ]);
    }

    /**
     * Prefer the precomputed `active_loan_exists` attribute (set by
     * `scopeWithActiveLoanFlag`) and fall back to a per-row query for single-model
     * reads like `GET /books/{book}`.
     */
    public function isAvailable(): bool
    {
        if (array_key_exists('active_loan_exists', $this->attributes)) {
            return ! (bool) $this->attributes['active_loan_exists'];
        }

        return ! $this->loans()
            ->whereIn('status', LoanStatus::onLoan())
            ->exists();
    }
}
