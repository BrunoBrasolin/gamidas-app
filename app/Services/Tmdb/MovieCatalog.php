<?php

namespace App\Services\Tmdb;

use App\Enums\WatchType;
use App\Models\Household;
use App\Models\WatchedItem;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Every movie on TMDB: found by title, by id, or through what the household
 * finished on Jellyfin. Failures are not cached and answer null.
 *
 * @phpstan-type Movie array{tmdb_id: int, title: string, original_title: string|null, year: int|null, overview: string|null, poster_path: string|null}
 */
class MovieCatalog
{
    /** Jellyfin movies listed at a time. */
    private const JELLYFIN_BATCH = 20;

    /** Seconds after which a Jellyfin batch answers with what it has. */
    private const JELLYFIN_BUDGET = 8;

    public function __construct(private readonly TmdbClient $tmdb, private readonly MediaDetails $details)
    {
        //
    }

    public function configured(): bool
    {
        return $this->tmdb->configured();
    }

    /**
     * Movies matching a title, the best matches first.
     *
     * @return array{movies: list<Movie>, next: int|null}|null next is the following page, if any
     */
    public function search(string $query, int $page = 1): ?array
    {
        $key = 'tmdb:search-movies:'.config('services.tmdb.language').':'.$page.':'.sha1(Str::lower($query));

        /** @var array{movies: list<Movie>, next: int|null}|null */
        return Cache::remember($key, now()->addHour(), function () use ($query, $page) {
            $found = $this->tmdb->get('search/movie', ['query' => $query, 'include_adult' => 'false', 'page' => $page]);

            if ($found === null) {
                return null;
            }

            $results = is_array($found['results'] ?? null) ? $found['results'] : [];

            return [
                'movies' => array_values(array_filter(array_map(self::movie(...), $results))),
                'next' => $page < (MediaDetails::int($found, 'total_pages') ?? 0) ? $page + 1 : null,
            ];
        });
    }

    /**
     * @return Movie|null
     */
    public function find(int $tmdbId): ?array
    {
        $key = 'tmdb:movie-card:'.config('services.tmdb.language').':'.$tmdbId;

        /** @var Movie|null */
        return Cache::remember($key, now()->addWeek(), fn () => self::movie($this->tmdb->get("movie/{$tmdbId}")));
    }

    /**
     * Movies the household finished on Jellyfin, the most recent first, with
     * who watched each. Movies TMDB does not know and those in $except are
     * left out.
     *
     * @param  list<int>  $except  TMDB ids.
     * @param  int  $from  Where to continue from, as given by the last batch.
     * @return array{movies: list<array<string, mixed>>, next: int|null}
     */
    public function fromJellyfin(Household $household, array $except, int $from = 0): array
    {
        $history = $household->watchedItems()
            ->where('type', WatchType::Movie)
            ->orderByDesc('watched_at')
            ->orderByDesc('id')
            ->get()
            // The same movie watched again, or by someone else.
            ->groupBy(fn (WatchedItem $item) => Str::lower($item->title).'|'.$item->year)
            ->values();
        $skip = array_flip($except);
        $movies = [];
        $deadline = hrtime(true) + self::JELLYFIN_BUDGET * 1_000_000_000;

        for ($index = $from; $index < $history->count(); $index++) {
            if (count($movies) === self::JELLYFIN_BATCH || hrtime(true) > $deadline) {
                return ['movies' => $movies, 'next' => $index];
            }

            $items = $history[$index];
            $tmdbId = $this->details->movieId($items->firstOrFail());

            if ($tmdbId === null || isset($skip[$tmdbId])) {
                continue;
            }

            $skip[$tmdbId] = true;
            $movie = $this->find($tmdbId);

            if ($movie !== null) {
                $movies[] = [...$movie, 'viewers' => $items->pluck('viewer')->filter()->unique()->values()->all()];
            }
        }

        return ['movies' => $movies, 'next' => null];
    }

    /**
     * @return Movie|null
     */
    private static function movie(mixed $data): ?array
    {
        $id = MediaDetails::int($data, 'id');
        $title = MediaDetails::str($data, 'title') ?? MediaDetails::str($data, 'original_title');

        if ($id === null || $title === null) {
            return null;
        }

        $year = (int) substr(MediaDetails::str($data, 'release_date') ?? '', 0, 4);

        return [
            'tmdb_id' => $id,
            'title' => Str::limit($title, 250),
            'original_title' => Str::limit(MediaDetails::str($data, 'original_title') ?? '', 250) ?: null,
            'year' => $year > 0 ? $year : null,
            'overview' => MediaDetails::str($data, 'overview'),
            'poster_path' => MediaDetails::str($data, 'poster_path'),
        ];
    }
}
