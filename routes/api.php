<?php

use App\Http\Controllers\Api\BookController;
use App\Http\Controllers\Api\LoanController;
use Illuminate\Support\Facades\Route;

Route::name('books.')
    ->prefix('books')
    ->whereNumber('book')
    ->group(function (): void {
        Route::get('/', [BookController::class, 'index'])->name('index');
        Route::get('{book}', [BookController::class, 'show'])->name('show');
    });

Route::middleware('member.key')
    ->scopeBindings()
    ->prefix('members/{member}/loans')
    ->name('members.loans.')
    ->whereNumber(['member', 'loan'])
    ->group(function (): void {
        Route::get('/', [LoanController::class, 'index'])->name('index');
        Route::post('/', [LoanController::class, 'store'])->name('store');
        Route::post('{loan}/return', [LoanController::class, 'returnBook'])->name('return');
        Route::post('{loan}/extend', [LoanController::class, 'extend'])->name('extend');
    });
