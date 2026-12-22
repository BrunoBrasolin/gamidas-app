import { Check, Eye, User } from 'lucide-react';
import { MoviePoster } from '@/components/movies/movie-poster';
import { TierPicker } from '@/components/tiers/tier-picker';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { useMovieResults } from '@/hooks/use-movie-results';
import type { MovieSource } from '@/hooks/use-movie-results';
import { markMovie, tmdbUrl, unmarkMovie } from '@/lib/movies';
import { cn } from '@/lib/utils';
import type { FoundMovie, WatchedMovie } from '@/types';

function Result({
    movie,
    watched,
}: {
    movie: FoundMovie;
    /** The user's own record, when they watched it. */
    watched: WatchedMovie | undefined;
}) {
    return (
        <li className="flex gap-3 rounded-xl border p-3">
            <a
                href={tmdbUrl(movie.tmdb_id)}
                target="_blank"
                rel="noopener noreferrer"
                aria-label={`${movie.title} no TMDB`}
                className="h-fit shrink-0 rounded-md outline-none focus-visible:ring-2 focus-visible:ring-ring"
            >
                <MoviePoster movie={movie} className="w-20 sm:w-24" />
            </a>
            <div className="flex min-w-0 flex-1 flex-col gap-2">
                <div className="min-w-0">
                    <h3 className="leading-snug font-medium">
                        {movie.title}
                        {movie.year !== null && (
                            <span className="ml-1.5 font-normal text-muted-foreground">
                                {movie.year}
                            </span>
                        )}
                    </h3>
                    {movie.original_title !== null &&
                        movie.original_title !== movie.title && (
                            <p className="truncate text-xs text-muted-foreground">
                                {movie.original_title}
                            </p>
                        )}
                    {movie.viewers && movie.viewers.length > 0 && (
                        <p className="flex items-center gap-1.5 text-xs text-muted-foreground">
                            <User className="size-3" aria-hidden />
                            {movie.viewers.join(', ')}
                        </p>
                    )}
                    {movie.overview !== null && (
                        <p className="mt-1 line-clamp-2 text-sm text-muted-foreground">
                            {movie.overview}
                        </p>
                    )}
                </div>
                <div className="mt-auto flex flex-wrap items-center gap-2">
                    <Button
                        size="sm"
                        variant={watched ? 'secondary' : 'outline'}
                        aria-pressed={watched !== undefined}
                        aria-label={`Já vi ${movie.title}`}
                        onClick={() =>
                            watched
                                ? unmarkMovie(watched)
                                : markMovie(movie, null)
                        }
                    >
                        {watched ? <Check /> : <Eye />}
                        Já vi
                    </Button>
                    <TierPicker
                        value={watched?.tier ?? null}
                        onChange={(tier) => markMovie(movie, tier)}
                    />
                </div>
            </div>
        </li>
    );
}

/**
 * Movies of a search or of the Jellyfin history, each to be marked as
 * watched or put straight in a tier.
 */
export function MovieResults({
    source,
    title,
    empty,
    watched,
}: {
    source: MovieSource;
    title: string;
    /** Shown when there is nothing to list. */
    empty: string;
    watched: Map<number, WatchedMovie>;
}) {
    const results = useMovieResults(source);

    return (
        <section className="space-y-3" aria-busy={results.loading}>
            <h2 className="flex items-center gap-2 text-sm font-medium text-muted-foreground">
                {title}
                {results.loading && <Spinner />}
            </h2>

            {results.movies.length > 0 && (
                <ul
                    className={cn(
                        'grid gap-3 lg:grid-cols-2',
                        results.loading && 'opacity-60',
                    )}
                >
                    {results.movies.map((movie) => (
                        <Result
                            key={movie.tmdb_id}
                            movie={movie}
                            watched={watched.get(movie.tmdb_id)}
                        />
                    ))}
                </ul>
            )}

            {results.error !== null ? (
                <p role="alert" className="text-sm text-destructive">
                    {results.error}
                </p>
            ) : (
                !results.loading &&
                !results.hasMore &&
                results.movies.length === 0 && (
                    <p className="text-sm text-muted-foreground">{empty}</p>
                )
            )}

            {results.hasMore && (
                <Button
                    variant="outline"
                    size="sm"
                    disabled={results.loadingMore}
                    onClick={results.loadMore}
                >
                    {results.loadingMore && <Spinner />}
                    Mostrar mais
                </Button>
            )}
        </section>
    );
}
