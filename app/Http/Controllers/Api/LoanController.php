<?php

namespace App\Http\Controllers\Api;

use App\Actions\BorrowBookAction;
use App\Actions\ExtendLoanAction;
use App\Actions\ReturnBookAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\BorrowBookRequest;
use App\Http\Requests\ListLoansRequest;
use App\Http\Resources\LoanResource;
use App\Models\Loan;
use App\Models\Member;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class LoanController extends Controller
{
    public function index(ListLoansRequest $request, Member $member): AnonymousResourceCollection
    {
        $status = $request->validated('status');

        $loans = $member->loans()
            ->with('book')
            ->when($status !== null, fn ($query) => $query->where('status', $status))
            ->latest('id')
            ->paginate(50);

        return LoanResource::collection($loans);
    }

    public function store(
        BorrowBookRequest $request,
        Member $member,
        BorrowBookAction $action,
    ): JsonResponse {
        $loan = $action->execute($member, (int) $request->validated('book_id'));

        return LoanResource::make($loan)
            ->response()
            ->setStatusCode(201);
    }

    public function returnBook(
        Member $member,
        Loan $loan,
        ReturnBookAction $action,
    ): LoanResource {
        return LoanResource::make($action->execute($loan));
    }

    public function extend(
        Member $member,
        Loan $loan,
        ExtendLoanAction $action,
    ): LoanResource {
        return LoanResource::make($action->execute($loan));
    }
}
