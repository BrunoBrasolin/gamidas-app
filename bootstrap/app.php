<?php

use App\Http\Middleware\EnsureUserBelongsToHousehold;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);

        // Markdown notes keep their exact whitespace (indentation, line breaks).
        // Knowledge page autosaves send a document whose text nodes must arrive
        // untouched ("a " + bold "word"), so nothing in them is trimmed.
        // (Global middleware runs before routing, so match the path.)
        $knowledgeAutosave = fn (Request $request) => $request->is('knowledge/pages/*/content');
        $middleware->trimStrings(except: ['content', $knowledgeAutosave]);
        $middleware->convertEmptyStringsToNull(except: [$knowledgeAutosave]);

        // A password change ends every session and "remember me" cookie made
        // with the old password.
        $middleware->authenticateSessions();

        $middleware->alias([
            'household' => EnsureUserBelongsToHousehold::class,
        ]);

        $middleware->web(append: [
            HandleAppearance::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
