import { router } from '@inertiajs/react';
import { toast } from 'sonner';
import movies from '@/routes/movies';
import type { Movie, Tier, WatchedMovie } from '@/types';

/** A poster's address at one of TMDB's widths. */
export function posterUrl(
    path: string | null,
    size: 'w154' | 'w185' | 'w342',
): string | null {
    return path === null ? null : `https://image.tmdb.org/t/p/${size}${path}`;
}

export function tmdbUrl(tmdbId: number): string {
    return `https://www.themoviedb.org/movie/${tmdbId}`;
}

/** The title with the year, which tells remakes apart. */
export function movieName(movie: Pick<Movie, 'title' | 'year'>): string {
    return movie.year === null ? movie.title : `${movie.title} (${movie.year})`;
}

/** The undo toast outlives the page, so it may run where there is no list. */
type Props = { movies?: WatchedMovie[] };

const OPTIONS = {
    preserveScroll: true,
    preserveState: true,
    only: ['movies', 'tiers'],
};

/** The list with a movie in the given tier, added first when it is new. */
function withMovie(
    list: WatchedMovie[],
    movie: Movie,
    tier: Tier | null,
): WatchedMovie[] {
    if (list.some((other) => other.tmdb_id === movie.tmdb_id)) {
        return list.map((other) =>
            other.tmdb_id === movie.tmdb_id ? { ...other, tier } : other,
        );
    }

    return [
        {
            tmdb_id: movie.tmdb_id,
            title: movie.title,
            original_title: movie.original_title,
            year: movie.year,
            poster_path: movie.poster_path,
            tier,
        },
        ...list,
    ];
}

/**
 * Mark a movie as watched, in a tier or waiting to be ranked. The page shows
 * it at once and goes back if the server refuses.
 */
export function markMovie(movie: Movie, tier: Tier | null): void {
    router
        .optimistic<Props>(({ movies: list }) =>
            list === undefined ? {} : { movies: withMovie(list, movie, tier) },
        )
        .put(movies.update.url(movie.tmdb_id), { tier }, OPTIONS);
}

/** Take a movie off the watched ones and the tier list, with a way back. */
export function unmarkMovie(movie: WatchedMovie): void {
    router
        .optimistic<Props>(({ movies: list }) => ({
            movies: list?.filter((other) => other.tmdb_id !== movie.tmdb_id),
        }))
        .delete(movies.destroy.url(movie.tmdb_id), {
            ...OPTIONS,
            onSuccess: () => {
                toast(`${movie.title} saiu dos seus filmes.`, {
                    action: {
                        label: 'Desfazer',
                        onClick: () => markMovie(movie, movie.tier),
                    },
                });
            },
        });
}
