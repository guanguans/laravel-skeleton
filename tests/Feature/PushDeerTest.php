<?php

/** @noinspection AnonymousFunctionStaticInspection */
/** @noinspection NullPointerExceptionInspection */
/** @noinspection PhpFieldAssignmentTypeMismatchInspection */
/** @noinspection PhpPossiblePolymorphicInvocationInspection */
/** @noinspection PhpUndefinedClassInspection */
/** @noinspection PhpUnhandledExceptionInspection */
/** @noinspection PhpVoidFunctionResultUsedInspection */
/** @noinspection SqlResolve */
/** @noinspection StaticClosureCanBeUsedInspection */
/** @noinspection PhpDynamicAsStaticMethodCallInspection */
/** @noinspection PhpUnusedAliasInspection */
declare(strict_types=1);

/**
 * Copyright (c) 2021-2026 guanguans<ityaozm@gmail.com>
 *
 * For the full copyright and license information, please view
 * the LICENSE file that was distributed with this source code.
 *
 * @see https://github.com/guanguans/laravel-skeleton
 */

use App\Listeners\PrepareRequestListener;
use App\Support\Facade\PushDeer;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

beforeEach(function (): void {
    // Carbon::setTestNow(now());
    // $this->freezeSecond();
    $this->freezeTime();
    Http::preventStrayRequests();
});

it('can push message', function (): void {
    Http::fake([
        '*://api2.pushdeer.com/message/push' => Http::response([
            'code' => 0,
            'content' => [
                'result' => [
                    '{"counts":1,"logs":[],"success":"ok"}',
                    '{"counts":1,"logs":[],"success":"ok"}',
                ],
            ],
        ]),
    ]);
    PushDeer::messagePush(
        fake()->text(),
        fake()->text(),
        fake()->randomElement(['image', 'markdown', 'text'])
    );
    Http::assertSentCount(1);
    Http::assertSent(
        fn (Request $request, Response $response): bool => $request->isJson()
            && $request->hasHeader('User-Agent')
            && $request->hasHeader('X-Date-Time', now()->toDateTimeString('m'))
            && $request->hasHeader(PrepareRequestListener::X_REQUEST_ID, TRACE_ID)
            && $response->ok()
    );

    Http::fake([
        '*://api2.pushdeer.com/message/no-content' => Http::response(status: SymfonyResponse::HTTP_NO_CONTENT),
    ]);
    PushDeer::asJson()->get('message/no-content');
    Http::assertSentCount(1);
    Http::assertSent(
        fn (Request $request, Response $response): bool => $request->isJson()
            && $request->hasHeader('User-Agent')
            && $request->hasHeader('X-Date-Time', now()->toDateTimeString('m'))
            && $request->hasHeader(PrepareRequestListener::X_REQUEST_ID, TRACE_ID)
            && $response->noContent()
    );
})->group(__DIR__, __FILE__);
