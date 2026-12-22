<?php

namespace App\Http\Controllers\TierLists;

use App\Enums\TierListKind;
use App\Http\Controllers\Controller;
use App\Models\Show;
use App\Models\TierListShare;
use App\Models\User;
use App\Models\UserMovie;
use App\Services\MovieListService;
use App\Services\ShowTierService;
use App\Services\Steam\SteamListsService;
use App\Services\Tmdb\TmdbClient;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The public, read-only page of a shared tier list, opened by anyone with
 * the link. It shows only the owner's first name and what identifies each
 * item: a game's name, a show's band, tour, venue and date, or a movie's
 * title, year and poster. Playtime, setlists, photo albums, watched movies
 * not ranked and everything else stay private.
 */
class PublicTierListController extends Controller
{
    public function __invoke(string $token, SteamListsService $games, ShowTierService $shows, MovieListService $movies): Response
    {
        $share = TierListShare::query()->with('user')->where('token', $token)->firstOrFail();
        $owner = $share->user->firstName();
        $tiers = match ($share->kind) {
            TierListKind::Games => $this->games($share->user, $games),
            TierListKind::Shows => $this->shows($share->user, $shows),
            TierListKind::Movies => $this->movies($share->user, $movies),
        };
        $count = array_sum(array_map('count', $tiers));
        $title = "Tier list de {$share->kind->subject()} de {$owner}";

        return Inertia::render('tier-list/public', [
            'kind' => $share->kind->value,
            'title' => $title,
            'tiers' => $tiers,
        ])->withViewData(['preview' => [
            // Read by the apps the link is sent to, which don't run scripts.
            'title' => $title,
            'description' => $count === 1
                ? '1 item classificado de S a F.'
                : "{$count} {$share->kind->subject()} classificados de S a F.",
            'url' => $share->url(),
            'image' => $this->cover($share->kind, $tiers),
        ]]);
    }

    /**
     * @return array<string, list<array{app_id: int, name: string}>>
     */
    private function games(User $user, SteamListsService $lists): array
    {
        return array_map(
            fn (array $games) => array_map(fn (array $game) => ['app_id' => $game['app_id'], 'name' => $game['name']], $games),
            $lists->tiers($user),
        );
    }

    /**
     * @return array<string, list<array{band: string, tour: string|null, venue: string, date: string}>>
     */
    private function shows(User $user, ShowTierService $service): array
    {
        return array_map(
            fn (array $shows) => array_map(fn (Show $show) => [
                'band' => $show->band,
                'tour' => $show->tour,
                'venue' => $show->venue,
                'date' => $show->show_date->toDateString(),
            ], $shows),
            $service->tiers($user),
        );
    }

    /**
     * @return array<string, list<array{tmdb_id: int, title: string, year: int|null, poster_path: string|null}>>
     */
    private function movies(User $user, MovieListService $lists): array
    {
        return array_map(
            fn (array $movies) => array_map(fn (UserMovie $movie) => [
                'tmdb_id' => $movie->tmdb_id,
                'title' => $movie->title,
                'year' => $movie->year,
                'poster_path' => $movie->poster_path,
            ], $movies),
            $lists->tiers($user),
        );
    }

    /**
     * The image of the best placed item: a game's store header or a movie's
     * poster. Shows have none.
     *
     * @param  array<string, list<array<string, mixed>>>  $tiers
     */
    private function cover(TierListKind $kind, array $tiers): ?string
    {
        $best = array_merge(...array_values($tiers))[0] ?? null;

        return match (true) {
            $best === null => null,
            $kind === TierListKind::Games => "https://shared.cloudflare.steamstatic.com/store_item_assets/steam/apps/{$best['app_id']}/header.jpg",
            $kind === TierListKind::Movies => TmdbClient::image($best['poster_path'], 'w500'),
            default => null,
        };
    }
}
