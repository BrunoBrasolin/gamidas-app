import { useEffect, useRef, useState } from 'react';
import { HttpError, jsonRequest } from '@/lib/http';
import movies from '@/routes/movies';
import type { FoundMovie } from '@/types';

/** Where a list of movies comes from. */
export type MovieSource =
    | { kind: 'search'; query: string }
    | { kind: 'jellyfin' };

type Batch = { movies: FoundMovie[]; next: number | null };

type Results = Batch & { key: string; error: string | null };

function batchUrl(source: MovieSource, from: number | null): string {
    return source.kind === 'search'
        ? movies.search.url({
              query: { query: source.query, page: from ?? 1 },
          })
        : movies.jellyfin.url({ query: { from: from ?? 0 } });
}

function messageOf(error: unknown): string {
    if (error instanceof HttpError) {
        return error.status === 429
            ? 'Muitas buscas em pouco tempo. Aguarde um instante.'
            : error.status === 503
              ? 'O TMDB não respondeu. Tente de novo em instantes.'
              : 'Não foi possível buscar os filmes.';
    }

    return 'Sem conexão com o servidor.';
}

/**
 * The movies of a source, a batch at a time. While another source loads, the
 * previous movies stay, flagged as loading.
 */
export function useMovieResults(source: MovieSource | null) {
    const [results, setResults] = useState<Results | null>(null);
    const [loadingMore, setLoadingMore] = useState(false);
    const more = useRef<AbortController | null>(null);
    const key = source === null ? null : batchUrl(source, null);

    useEffect(() => {
        if (key === null) {
            return;
        }

        const controller = new AbortController();

        jsonRequest<Batch>('GET', key, undefined, controller.signal)
            .then((batch) => setResults({ ...batch, key, error: null }))
            .catch((error: unknown) => {
                if (!controller.signal.aborted) {
                    setResults({
                        key,
                        movies: [],
                        next: null,
                        error: messageOf(error),
                    });
                }
            });

        return () => {
            controller.abort();
            more.current?.abort();
        };
    }, [key]);

    function loadMore() {
        if (source === null || results === null || results.next === null) {
            return;
        }

        const controller = new AbortController();
        more.current = controller;
        setLoadingMore(true);

        jsonRequest<Batch>(
            'GET',
            batchUrl(source, results.next),
            undefined,
            controller.signal,
        )
            .then((batch) =>
                setResults((current) => {
                    if (current === null || current.key !== key) {
                        return current;
                    }

                    // TMDB may repeat a movie on the next page.
                    const known = new Set(
                        current.movies.map((movie) => movie.tmdb_id),
                    );

                    return {
                        ...current,
                        next: batch.next,
                        error: null,
                        movies: [
                            ...current.movies,
                            ...batch.movies.filter(
                                (movie) => !known.has(movie.tmdb_id),
                            ),
                        ],
                    };
                }),
            )
            .catch((error: unknown) => {
                if (!controller.signal.aborted) {
                    setResults(
                        (current) =>
                            current && { ...current, error: messageOf(error) },
                    );
                }
            })
            .finally(() => setLoadingMore(false));
    }

    return {
        movies: results?.movies ?? [],
        error: results?.key === key ? (results?.error ?? null) : null,
        hasMore: results?.key === key && results?.next !== null,
        loading: key !== null && results?.key !== key,
        loadingMore,
        loadMore,
    };
}
