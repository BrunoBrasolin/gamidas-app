<?php

namespace App\Http\Controllers\Movies;

use App\Enums\TierListKind;
use App\Enums\WatchType;
use App\Http\Controllers\Concerns\InteractsWithHousehold;
use App\Http\Controllers\Controller;
use App\Http\Requests\Movies\MovieSearchRequest;
use App\Http\Requests\Tiers\TierListRequest;
use App\Http\Requests\Tiers\TierRequest;
use App\Models\User;
use App\Models\UserMovie;
use App\Services\MovieListService;
use App\Services\TierListShareService;
use App\Services\Tmdb\MovieCatalog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The movies the signed-in user watched, found on TMDB, and their tier list.
 */
class MovieController extends Controller
{
    use InteractsWithHousehold;

    public function __construct(private readonly MovieListService $lists, private readonly MovieCatalog $catalog)
    {
        //
    }

    public function index(Request $request): Response
    {
        return Inertia::render('movies/index', [
            'movies' => $this->movies($this->user($request)),
            'searchable' => $this->catalog->configured(),
            'hasJellyfin' => $this->household($request)->watchedItems()->where('type', WatchType::Movie)->exists(),
        ]);
    }

    /**
     * Every movie matching a title, for the search box.
     */
    public function search(MovieSearchRequest $request): JsonResponse
    {
        $results = $this->catalog->search($request->title(), $request->page());

        return $results === null
            ? response()->json(['message' => 'O TMDB não respondeu. Tente de novo em instantes.'], 503)
            : response()->json($results);
    }

    /**
     * What the household finished on Jellyfin and the user has not marked.
     */
    public function jellyfin(Request $request): JsonResponse
    {
        $marked = $this->lists->watched($this->user($request))->map(fn (UserMovie $movie) => $movie->tmdb_id);

        return response()->json($this->catalog->fromJellyfin(
            $this->household($request),
            array_values($marked->all()),
            max(0, $request->integer('from')),
        ));
    }

    public function tiers(Request $request, TierListShareService $shares): Response
    {
        $user = $this->user($request);

        return Inertia::render('movies/tiers', [
            'tiers' => array_map(
                fn (array $movies) => array_map(fn (UserMovie $movie) => $movie->tmdb_id, $movies),
                $this->lists->tiers($user),
            ),
            'movies' => $this->movies($user),
            'shareUrl' => $shares->url($user, TierListKind::Movies),
        ]);
    }

    public function updateTiers(TierListRequest $request): RedirectResponse
    {
        $this->lists->setTiers($this->user($request), $request->tiers());

        return back();
    }

    /**
     * Mark a movie as watched, in a tier or waiting to be ranked.
     */
    public function update(TierRequest $request, int $tmdbId): RedirectResponse
    {
        $this->lists->mark($this->user($request), $tmdbId, $request->tier());

        return back();
    }

    /**
     * The user has not watched it after all.
     */
    public function destroy(Request $request, int $tmdbId): RedirectResponse
    {
        $this->lists->unmark($this->user($request), $tmdbId);

        return back();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function movies(User $user): array
    {
        return array_values($this->lists->watched($user)->map(fn (UserMovie $movie) => [
            'tmdb_id' => $movie->tmdb_id,
            'title' => $movie->title,
            'original_title' => $movie->original_title,
            'year' => $movie->year,
            'poster_path' => $movie->poster_path,
            'tier' => $movie->tier?->value,
        ])->all());
    }
}
