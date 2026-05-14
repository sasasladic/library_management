<?php

namespace App\Providers;

use App\Events\BookBorrowed;
use App\Events\BookReturned;
use App\Events\LoanExtended;
use App\Events\LoanMarkedOverdue;
use App\Listeners\LogLoanExtended;
use App\Listeners\LogLoanReturned;
use App\Listeners\NotifyOverdue;
use App\Listeners\SendBorrowConfirmation;
use Dedoc\Scramble\Scramble;
use Dedoc\Scramble\Support\Generator\OpenApi;
use Dedoc\Scramble\Support\Generator\Operation;
use Dedoc\Scramble\Support\Generator\SecurityRequirement;
use Dedoc\Scramble\Support\Generator\SecurityScheme;
use Dedoc\Scramble\Support\RouteInfo;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Event::listen(BookBorrowed::class, SendBorrowConfirmation::class);
        Event::listen(BookReturned::class, LogLoanReturned::class);
        Event::listen(LoanExtended::class, LogLoanExtended::class);
        Event::listen(LoanMarkedOverdue::class, NotifyOverdue::class);

        Scramble::extendOpenApi(function (OpenApi $openApi): void {
            $scheme = SecurityScheme::apiKey('header', 'X-Member-Key')
                ->as('MemberKey')
                ->setDescription('Paste the member API key (header `X-Member-Key`). Seeded test keys are listed on the Overview page.');

            $openApi->components->addSecurityScheme($scheme->schemeName, $scheme);
        });

        Scramble::configure()->withOperationTransformers(function (Operation $operation, RouteInfo $routeInfo): void {
            if (in_array('member.key', $routeInfo->route->gatherMiddleware(), true)) {
                $operation->addSecurity(new SecurityRequirement(['MemberKey' => []]));
            }
        });
    }
}
