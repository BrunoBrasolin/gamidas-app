<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class HandleAppearance
{
    /**
     * Themed looks: dark themes with their own palette in app.css. The html
     * gets both `dark` and the theme's class. Keep in step with `THEMES` in
     * resources/js/hooks/use-appearance.tsx.
     *
     * @var list<string>
     */
    public const THEMES = ['dune', 'neo-tokyo', 'mutant', 'fantastic', 'doom'];

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $appearance = $request->cookie('appearance');

        if (! in_array($appearance, ['light', 'dark', 'system', ...self::THEMES], true)) {
            $appearance = 'system';
        }

        View::share('appearance', $appearance);
        View::share('appearanceTheme', in_array($appearance, self::THEMES, true) ? $appearance : null);

        return $next($request);
    }
}
