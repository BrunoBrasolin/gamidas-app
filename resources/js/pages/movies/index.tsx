import { Head } from '@inertiajs/react';
import { Clapperboard, Film, Search } from 'lucide-react';
import { useEffect, useMemo, useState } from 'react';
import { EmptyState } from '@/components/finance/empty-state';
import { PageHeader } from '@/components/finance/page-header';
import { MovieDialog } from '@/components/movies/movie-dialog';
import { MoviePoster } from '@/components/movies/movie-poster';
import { MovieResults } from '@/components/movies/movie-results';
import { MoviesTabs } from '@/components/movies/movies-tabs';
import { TmdbCredit } from '@/components/movies/tmdb-credit';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { movieName } from '@/lib/movies';
import { tierClass } from '@/lib/tiers';
import { cn } from '@/lib/utils';
import movies from '@/routes/movies';
import type { WatchedMovie } from '@/types';

/** Pause in typing before searching. */
const SEARCH_DELAY = 350;

function MovieTile({
    movie,
    onOpen,
}: {
    movie: WatchedMovie;
    onOpen: () => void;
}) {
    return (
        <button
            type="button"
            onClick={onOpen}
            className="group space-y-1.5 rounded-md text-left outline-none focus-visible:ring-2 focus-visible:ring-ring"
        >
            <span className="relative block">
                <MoviePoster
                    movie={movie}
                    className="w-full transition-opacity group-hover:opacity-85"
                />
                {movie.tier !== null && (
                    <span
                        className={cn(
                            'absolute top-1.5 right-1.5 flex size-6 items-center justify-center rounded-md text-xs font-bold shadow',
                            tierClass(movie.tier),
                        )}
                    >
                        <span className="sr-only">Tier </span>
                        {movie.tier}
                    </span>
                )}
            </span>
            <span className="line-clamp-2 block text-xs leading-tight">
                {movieName(movie)}
            </span>
        </button>
    );
}

export default function MoviesIndex({
    movies: list,
    searchable,
    hasJellyfin,
}: {
    movies: WatchedMovie[];
    /** Whether the server can reach TMDB. */
    searchable: boolean;
    hasJellyfin: boolean;
}) {
    const [input, setInput] = useState('');
    const [query, setQuery] = useState('');
    const [jellyfin, setJellyfin] = useState(false);
    const [open, setOpen] = useState<number | null>(null);

    const watched = useMemo(
        () => new Map(list.map((movie) => [movie.tmdb_id, movie])),
        [list],
    );
    const unranked = list.filter((movie) => movie.tier === null).length;

    useEffect(() => {
        const typed = input.trim().replace(/\s+/g, ' ');
        const timer = window.setTimeout(
            () => setQuery(typed),
            typed === '' ? 0 : SEARCH_DELAY,
        );

        return () => window.clearTimeout(timer);
    }, [input]);

    return (
        <>
            <Head title="Filmes" />
            <div className="flex flex-1 flex-col gap-6 p-4">
                <PageHeader
                    title="Filmes"
                    description="Os filmes que você já viu, em qualquer lugar. Busque, marque e classifique."
                />

                <MoviesTabs />

                {searchable ? (
                    <div className="flex flex-col gap-2 sm:flex-row">
                        <div className="relative flex-1 sm:max-w-xl">
                            <Search
                                className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                                aria-hidden
                            />
                            <Input
                                type="search"
                                placeholder="Buscar qualquer filme"
                                aria-label="Buscar qualquer filme"
                                className="pl-9"
                                maxLength={100}
                                value={input}
                                onChange={(event) =>
                                    setInput(event.target.value)
                                }
                            />
                        </div>
                        {hasJellyfin && (
                            <Button
                                variant={jellyfin ? 'secondary' : 'outline'}
                                aria-pressed={jellyfin}
                                onClick={() => {
                                    setInput('');
                                    setQuery('');
                                    setJellyfin(!jellyfin || query !== '');
                                }}
                            >
                                <Clapperboard />
                                Vistos no Jellyfin
                            </Button>
                        )}
                    </div>
                ) : (
                    <p className="rounded-xl border border-dashed p-4 text-sm text-muted-foreground">
                        A busca de filmes funciona quando o TMDB estiver
                        configurado no servidor (TMDB_TOKEN).
                    </p>
                )}

                {query !== '' ? (
                    <MovieResults
                        source={{ kind: 'search', query }}
                        title={`Resultados para “${query}”`}
                        empty="Nenhum filme encontrado. Tente o título original."
                        watched={watched}
                    />
                ) : jellyfin ? (
                    <MovieResults
                        source={{ kind: 'jellyfin' }}
                        title="Terminados pela casa no Jellyfin que você ainda não marcou"
                        empty="Você já marcou todos os filmes do Jellyfin."
                        watched={watched}
                    />
                ) : list.length === 0 ? (
                    <EmptyState
                        icon={Film}
                        title="Nenhum filme marcado"
                        description="Busque um filme e toque em “Já vi”, ou direto na letra do tier."
                    />
                ) : (
                    <section className="space-y-3">
                        <h2 className="text-sm font-medium text-muted-foreground">
                            {list.length}{' '}
                            {list.length === 1
                                ? 'filme assistido'
                                : 'filmes assistidos'}
                            {unranked > 0 && ` · ${unranked} sem tier`}
                        </h2>
                        <ul className="grid grid-cols-3 gap-3 sm:grid-cols-4 md:grid-cols-5 lg:grid-cols-6 xl:grid-cols-8">
                            {list.map((movie) => (
                                <li key={movie.tmdb_id}>
                                    <MovieTile
                                        movie={movie}
                                        onOpen={() => setOpen(movie.tmdb_id)}
                                    />
                                </li>
                            ))}
                        </ul>
                    </section>
                )}

                <div className="mt-auto">
                    <TmdbCredit />
                </div>
            </div>

            <MovieDialog
                movie={open === null ? null : (watched.get(open) ?? null)}
                onClose={() => setOpen(null)}
            />
        </>
    );
}

MoviesIndex.layout = {
    breadcrumbs: [{ title: 'Filmes', href: movies.index() }],
};
