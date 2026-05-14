# Library Management API

API-only Laravel 13 backend for borrowing, returning and extending book loans.

## Prerequisites

- PHP 8.3+ with `pdo_mysql` (and `pcntl` for the concurrency test)
- Composer 2+
- MySQL 8 on `127.0.0.1:3306` (`.env.example` assumes `root` / empty password; edit `.env` if yours differs)

## Setup

```bash
composer install
cp .env.example .env && php artisan key:generate

mysql -uroot -e "CREATE DATABASE library_management CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -uroot -e "CREATE DATABASE library_management_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

php artisan migrate --seed
```

## Running

Two processes in separate terminals:

```bash
php artisan serve              # terminal 1
php artisan queue:work         # terminal 2
```

The queue worker is required: two domain events (`BookBorrowed`, `LoanMarkedOverdue`) have `ShouldQueue` listeners. HTTP responses still succeed without it, but the async side-effects don't fire.

## API docs

http://localhost:8000/docs/api

OpenAPI 3 spec served via Stoplight Elements. Generated from controllers, FormRequests and Resources by [`dedoc/scramble`](https://scramble.dedoc.co/).

## Test member keys

Member-scoped endpoints require an `X-Member-Key` header. The seeder creates three predictable keys:

| Member | id | `X-Member-Key` |
|---|---|---|
| Alice  | 1 | `alicekey00000000000000000000000000000000000000000000000000000000` |
| Bob    | 2 | `bobkey0000000000000000000000000000000000000000000000000000000000` |
| Carol  | 3 | `carolkey000000000000000000000000000000000000000000000000000000000` |

## Concurrency smoke test

The headline guarantee: two members cannot borrow the same book.

```bash
ALICE="alicekey00000000000000000000000000000000000000000000000000000000"
BOB="bobkey0000000000000000000000000000000000000000000000000000000000"

curl -s -X POST http://localhost:8000/api/members/1/loans \
  -H "X-Member-Key: $ALICE" -H "Content-Type: application/json" \
  -d '{"book_id": 1}'                                                # 201

curl -s -w "\nHTTP %{http_code}\n" -X POST http://localhost:8000/api/members/2/loans \
  -H "X-Member-Key: $BOB" -H "Content-Type: application/json" \
  -d '{"book_id": 1}'                                                # 409, "Book is already on loan."
```

## Tests

```bash
php artisan test
```

23 feature tests. `tests/Feature/ConcurrencyTest.php` uses `pcntl_fork` to spawn two real OS processes racing to borrow the same book; the test asserts exactly one wins.
