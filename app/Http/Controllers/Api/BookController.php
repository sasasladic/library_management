<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\BookResource;
use App\Models\Book;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class BookController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $books = Book::query()
            ->withActiveLoanFlag()
            ->orderBy('title')
            ->paginate(50);

        return BookResource::collection($books);
    }

    public function show(Book $book): BookResource
    {
        return BookResource::make($book);
    }
}
