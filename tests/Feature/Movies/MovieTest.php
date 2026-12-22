<?php

namespace Tests\Feature\Movies;

use App\Enums\Tier;
use App\Models\User;
use App\Models\UserMovie;
use App\Models\WatchedItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\CreatesHousehold;
use Tests\TestCase;

class MovieTest extends TestCase
{
    use CreatesHousehold, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createHousehold();
        Http::preventStrayRequests();
        config(['services.tmdb.token' => 'test-token', 'services.tmdb.language' => 'pt-BR']);
    }

    /**
     * @return array<string, mixed>
     */
    private function tmdbMovie(int $id, string $title, string $date = '2014-11-05'): array
    {
        return ['id' => $id, 'title' => $title, 'original_title' => "{$title} (original)", 'release_date' => $date, 'overview' => 'Sinopse.', 'poster_path' => "/{$id}.jpg"];
    }

    private function watched(User $user, int $id, ?Tier $tier = null, int $position = 0): UserMovie
    {
        return UserMovie::query()->create(['user_id' => $user->id, 'tmdb_id' => $id, 'title' => "Filme {$id}", 'year' => 2000, 'tier' => $tier, 'position' => $position]);
    }

    /**
     * @return array<int, string|null> tier by TMDB id, in order
     */
    private function listOf(User $user): array
    {
        return UserMovie::query()->where('user_id', $user->id)->orderBy('position')->orderBy('id')->get()
            ->mapWithKeys(fn (UserMovie $movie) => [$movie->tmdb_id => $movie->tier?->value])->all();
    }

    public function test_the_search_finds_any_movie_on_tmdb_and_is_cached(): void
    {
        Http::fake(['api.themoviedb.org/3/search/movie*' => Http::response([
            'results' => [$this->tmdbMovie(157336, 'Interestelar'), ['id' => 5, 'title' => 'Sem data', 'release_date' => '', 'poster_path' => null], ['id' => 6]],
            'total_pages' => 3,
        ])]);
        $this->actingAs($this->bruno);

        foreach (range(1, 2) as $time) {
            $this->getJson(route('movies.search', ['query' => ' interestelar ', 'page' => 2]))
                ->assertOk()
                ->assertExactJson([
                    'movies' => [
                        ['tmdb_id' => 157336, 'title' => 'Interestelar', 'original_title' => 'Interestelar (original)', 'year' => 2014, 'overview' => 'Sinopse.', 'poster_path' => '/157336.jpg'],
                        ['tmdb_id' => 5, 'title' => 'Sem data', 'original_title' => null, 'year' => null, 'overview' => null, 'poster_path' => null],
                    ],
                    'next' => 3,
                ]);
        }

        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request) => $request['query'] === 'interestelar' && $request['page'] === 2 && $request['include_adult'] === 'false');
    }

    public function test_the_search_needs_a_title_and_reports_tmdb_failures(): void
    {
        Http::fake(['api.themoviedb.org/*' => Http::response([], 500)]);
        $this->actingAs($this->bruno);

        $this->getJson(route('movies.search', ['query' => ' ']))->assertJsonValidationErrors('query');
        $this->getJson(route('movies.search', ['query' => 'duna', 'page' => 0]))->assertJsonValidationErrors('page');
        $this->getJson(route('movies.search', ['query' => 'duna']))->assertStatus(503);
    }

    public function test_a_movie_is_marked_as_watched_and_put_in_a_tier(): void
    {
        Http::fake([
            'api.themoviedb.org/3/movie/157336*' => Http::response($this->tmdbMovie(157336, 'Interestelar')),
            'api.themoviedb.org/3/movie/438631*' => Http::response($this->tmdbMovie(438631, 'Duna', '2021-09-15')),
        ]);
        $this->actingAs($this->bruno);

        $this->put(route('movies.update', 157336), ['tier' => null])->assertSessionHasNoErrors()->assertRedirect();
        // Straight to a tier marks it as watched too.
        $this->put(route('movies.update', 438631), ['tier' => 'A'])->assertSessionHasNoErrors();
        $this->put(route('movies.update', 157336), ['tier' => 'A'])->assertSessionHasNoErrors();
        // The same tier keeps the place.
        $this->put(route('movies.update', 438631), ['tier' => 'A'])->assertSessionHasNoErrors();

        Http::assertSentCount(2);
        $this->get(route('movies.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('movies/index', false)
                ->where('searchable', true)
                ->where('hasJellyfin', false)
                ->has('movies', 2)
                ->where('movies.0', ['tmdb_id' => 438631, 'title' => 'Duna', 'original_title' => 'Duna (original)', 'year' => 2021, 'poster_path' => '/438631.jpg', 'tier' => 'A'])
                ->where('movies.1.tier', 'A'));
        $this->get(route('movies.tiers'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('movies/tiers', false)
                ->where('tiers.A', [438631, 157336])
                ->where('tiers.S', [])
                ->has('movies', 2)
                ->where('shareUrl', null));

        // Off the tier list it is still watched.
        $this->put(route('movies.update', 438631), ['tier' => null])->assertSessionHasNoErrors();
        $this->assertSame([438631 => null, 157336 => 'A'], $this->listOf($this->bruno));

        $this->put(route('movies.update', 157336), ['tier' => 'X'])->assertSessionHasErrors('tier');
    }

    public function test_a_movie_tmdb_does_not_give_is_not_marked(): void
    {
        Http::fake(['api.themoviedb.org/*' => Http::response([], 404)]);

        $this->actingAs($this->bruno)->put(route('movies.update', 1), ['tier' => 'S'])->assertSessionHasErrors('movie');

        $this->assertDatabaseCount('user_movies', 0);
    }

    public function test_unmarking_removes_only_the_users_own_movie(): void
    {
        $this->watched($this->bruno, 10, Tier::S);
        $this->watched($this->leticia, 10, Tier::F);

        $this->actingAs($this->bruno)->delete(route('movies.destroy', 10))->assertRedirect();

        $this->assertSame([], $this->listOf($this->bruno));
        $this->assertSame([10 => 'F'], $this->listOf($this->leticia));
    }

    public function test_saving_the_tier_list_orders_it_and_keeps_the_rest_watched(): void
    {
        $this->watched($this->bruno, 10, Tier::S);
        $this->watched($this->bruno, 20);
        $this->watched($this->bruno, 30, Tier::B);
        $this->watched($this->leticia, 10, Tier::F);

        $this->actingAs($this->bruno)
            ->put(route('movies.tiers.update'), ['tiers' => ['S' => [20, 10]]])
            ->assertSessionHasNoErrors();

        $this->get(route('movies.tiers'))
            ->assertInertia(fn (Assert $page) => $page->where('tiers.S', [20, 10])->where('tiers.B', [])->has('movies', 3));
        $this->assertNull($this->listOf($this->bruno)[30]);
        $this->assertSame([10 => 'F'], $this->listOf($this->leticia));
    }

    public function test_repeated_and_unwatched_movies_are_refused(): void
    {
        $this->watched($this->bruno, 10);
        $this->watched($this->leticia, 20);
        $this->actingAs($this->bruno);

        foreach ([['S' => [10], 'A' => [10]], ['S' => [20]]] as $tiers) {
            $this->put(route('movies.tiers.update'), ['tiers' => $tiers])->assertSessionHasErrors('tiers');
        }

        $this->assertSame([10 => null], $this->listOf($this->bruno));
    }

    public function test_the_households_jellyfin_movies_not_marked_yet_are_offered(): void
    {
        Http::fake([
            'api.themoviedb.org/3/search/movie*' => Http::response(['results' => []]),
            'api.themoviedb.org/3/movie/157336*' => Http::response($this->tmdbMovie(157336, 'Interestelar')),
        ]);
        $history = WatchedItem::factory()->for($this->household);
        $history->create(['title' => 'Interestelar', 'provider_ids' => ['tmdb' => '157336'], 'viewer' => 'bruno']);
        $history->create(['title' => 'Interestelar', 'provider_ids' => ['tmdb' => '157336'], 'viewer' => 'leticia']);
        $history->create(['title' => 'Já marcado', 'provider_ids' => ['tmdb' => '10']]);
        $history->create(['title' => 'Vídeo de família', 'provider_ids' => null]);
        $history->episode()->create();
        WatchedItem::factory()->for($this->createOutsider()->household())->create(['title' => 'De outra casa', 'provider_ids' => ['tmdb' => '99']]);
        $this->watched($this->bruno, 10);

        $this->actingAs($this->bruno)
            ->getJson(route('movies.jellyfin'))
            ->assertOk()
            ->assertJsonCount(1, 'movies')
            ->assertJsonPath('movies.0.tmdb_id', 157336)
            ->assertJsonPath('movies.0.viewers', ['leticia', 'bruno'])
            ->assertJsonPath('next', null);
        $this->get(route('movies.index'))->assertInertia(fn (Assert $page) => $page->where('hasJellyfin', true));
    }

    public function test_jellyfin_movies_come_in_batches(): void
    {
        Http::fake(fn (Request $request) => Http::response($this->tmdbMovie((int) basename((string) parse_url($request->url(), PHP_URL_PATH)), 'Filme')));

        foreach (range(1, 23) as $id) {
            WatchedItem::factory()->for($this->household)->create(['title' => "Filme {$id}", 'provider_ids' => ['tmdb' => (string) $id]]);
        }

        $this->actingAs($this->bruno);
        $this->getJson(route('movies.jellyfin'))->assertJsonCount(20, 'movies')->assertJsonPath('next', 20);
        $this->getJson(route('movies.jellyfin', ['from' => 20]))->assertJsonCount(3, 'movies')->assertJsonPath('next', null);
    }

    public function test_without_a_tmdb_token_the_marked_movies_still_show(): void
    {
        config(['services.tmdb.token' => null]);
        $this->watched($this->bruno, 10, Tier::S);

        $this->actingAs($this->bruno)->get(route('movies.index'))
            ->assertInertia(fn (Assert $page) => $page->where('searchable', false)->has('movies', 1));
        $this->getJson(route('movies.search', ['query' => 'duna']))->assertStatus(503);
    }

    public function test_guests_are_sent_to_the_login_page(): void
    {
        $this->get(route('movies.index'))->assertRedirect(route('login'));
        $this->put(route('movies.update', 10), ['tier' => 'S'])->assertRedirect(route('login'));
    }
}
