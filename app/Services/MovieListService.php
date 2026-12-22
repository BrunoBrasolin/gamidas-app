<?php

namespace App\Services;

use App\Enums\Tier;
use App\Models\User;
use App\Models\UserMovie;
use App\Services\Tmdb\MovieCatalog;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The movies a user watched and their tier list of them. Only watched movies
 * can be ranked, so ranking a movie marks it as watched, and unmarking it
 * takes it off the tier list.
 */
class MovieListService
{
    public function __construct(private readonly MovieCatalog $catalog)
    {
        //
    }

    /**
     * Every movie the user watched, the last marked first.
     *
     * @return Collection<int, UserMovie>
     */
    public function watched(User $user): Collection
    {
        return UserMovie::query()->where('user_id', $user->id)->orderByDesc('id')->get();
    }

    /**
     * The tier list: each tier's movies, in order.
     *
     * @return array<string, list<UserMovie>>
     */
    public function tiers(User $user): array
    {
        $movies = UserMovie::query()
            ->where('user_id', $user->id)
            ->whereNotNull('tier')
            ->orderBy('position')
            ->orderBy('id')
            ->get();
        $tiers = array_fill_keys(Tier::values(), []);

        foreach ($movies as $movie) {
            if ($movie->tier !== null) {
                $tiers[$movie->tier->value][] = $movie;
            }
        }

        return $tiers;
    }

    /**
     * Mark a movie as watched, at the end of a tier or waiting to be ranked
     * (null). A movie already in that tier keeps its place.
     *
     * @throws ValidationException when TMDB does not give the movie
     */
    public function mark(User $user, int $tmdbId, ?Tier $tier): UserMovie
    {
        $movie = UserMovie::query()->where('user_id', $user->id)->where('tmdb_id', $tmdbId)->first();

        if ($movie === null) {
            $found = $this->catalog->find($tmdbId);

            if ($found === null) {
                throw ValidationException::withMessages(['movie' => 'Não foi possível buscar esse filme no TMDB agora.']);
            }

            unset($found['overview'], $found['tmdb_id']);
            $movie = UserMovie::query()->createOrFirst(['user_id' => $user->id, 'tmdb_id' => $tmdbId], $found);
        }

        if ($movie->tier !== $tier) {
            $movie->update(['tier' => $tier, 'position' => $tier === null ? 0 : $this->nextPosition($user, $tier)]);
        }

        return $movie;
    }

    public function unmark(User $user, int $tmdbId): void
    {
        UserMovie::query()->where('user_id', $user->id)->where('tmdb_id', $tmdbId)->delete();
    }

    /**
     * Replace the whole tier list with the given order. Watched movies left
     * out stay watched, waiting to be ranked.
     *
     * @param  array<string, list<int>>  $tiers  TMDB ids by tier, in order.
     *
     * @throws ValidationException
     */
    public function setTiers(User $user, array $tiers): void
    {
        $ids = array_merge(...array_values($tiers));

        if (count($ids) !== count(array_unique($ids))) {
            throw ValidationException::withMessages(['tiers' => 'Um filme só pode estar em um tier.']);
        }

        $movies = $this->watched($user)->keyBy('tmdb_id');

        if (array_diff($ids, $movies->keys()->all()) !== []) {
            throw ValidationException::withMessages(['tiers' => 'Algum filme não está entre os que você assistiu.']);
        }

        DB::transaction(function () use ($movies, $tiers) {
            foreach (Tier::cases() as $tier) {
                foreach ($tiers[$tier->value] ?? [] as $position => $tmdbId) {
                    $movies->pull($tmdbId)?->update(['tier' => $tier, 'position' => $position]);
                }
            }

            foreach ($movies as $movie) {
                $movie->update(['tier' => null, 'position' => 0]);
            }
        });
    }

    private function nextPosition(User $user, Tier $tier): int
    {
        $last = UserMovie::query()->where('user_id', $user->id)->where('tier', $tier->value)->max('position');

        return is_numeric($last) ? (int) $last + 1 : 0;
    }
}
