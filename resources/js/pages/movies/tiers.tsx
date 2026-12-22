import { Head, Link } from '@inertiajs/react';
import { Film, Plus, Search } from 'lucide-react';
import { useMemo, useState } from 'react';
import { EmptyState } from '@/components/finance/empty-state';
import { PageHeader } from '@/components/finance/page-header';
import { MoviePoster } from '@/components/movies/movie-poster';
import { MoviesTabs } from '@/components/movies/movies-tabs';
import { TmdbCredit } from '@/components/movies/tmdb-credit';
import { ShareTierList } from '@/components/tiers/share-tier-list';
import { TierBoard } from '@/components/tiers/tier-board';
import type { TierOrder } from '@/components/tiers/tier-board';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { normalize } from '@/lib/games';
import { movieName } from '@/lib/movies';
import movies from '@/routes/movies';
import type { WatchedMovie } from '@/types';

export default function MoviesTiers({
    tiers,
    movies: list,
    shareUrl,
}: {
    tiers: TierOrder;
    movies: WatchedMovie[];
    shareUrl: string | null;
}) {
    const [query, setQuery] = useState('');
    const byId = useMemo(
        () => new Map(list.map((movie) => [movie.tmdb_id, movie])),
        [list],
    );

    function item(id: number) {
        const movie = byId.get(id);

        if (!movie) {
            return null;
        }

        return {
            name: movieName(movie),
            href: null,
            art: <MoviePoster movie={movie} className="w-full" />,
        };
    }

    function pool(placed: Set<number>): number[] {
        const needle = normalize(query.trim());

        return list
            .filter(
                (movie) =>
                    !placed.has(movie.tmdb_id) &&
                    (needle === '' ||
                        normalize(
                            `${movieName(movie)} ${movie.original_title ?? ''}`,
                        ).includes(needle)),
            )
            .map((movie) => movie.tmdb_id);
    }

    return (
        <>
            <Head title="Tier list de filmes" />
            <div className="flex flex-1 flex-col gap-6 p-4 pb-28">
                <PageHeader
                    title="Filmes"
                    description="O seu ranking dos filmes que você já viu."
                >
                    <Button variant="outline" asChild>
                        <Link href={movies.index()}>
                            <Plus />
                            Adicionar filmes
                        </Link>
                    </Button>
                    <ShareTierList
                        kind="movies"
                        url={shareUrl}
                        visible="o título, o ano e o pôster dos filmes classificados"
                    />
                </PageHeader>

                <MoviesTabs />

                {list.length === 0 ? (
                    <EmptyState
                        icon={Film}
                        title="Nenhum filme para classificar"
                        description="Busque os filmes que você já viu e marque; eles aparecem aqui."
                    >
                        <Button asChild>
                            <Link href={movies.index()}>Buscar filmes</Link>
                        </Button>
                    </EmptyState>
                ) : (
                    <TierBoard
                        saved={tiers}
                        saveUrl={movies.tiers.update.url()}
                        item={item}
                        tileClassName="w-14 sm:w-20"
                        summary={(placed) => {
                            const left = list.length - placed.size;

                            return (
                                <>
                                    Arraste os filmes para os tiers, ou toque
                                    num filme e depois na letra do tier.{' '}
                                    {placed.size}{' '}
                                    {placed.size === 1
                                        ? 'filme classificado'
                                        : 'filmes classificados'}
                                    {left > 0 &&
                                        ` · ${left} ${left === 1 ? 'falta' : 'faltam'}`}
                                    .
                                </>
                            );
                        }}
                        pool={pool}
                        filterKey={query}
                        emptyPool={
                            query.trim() !== ''
                                ? 'Nenhum filme sem tier com esse nome.'
                                : 'Todos os filmes que você marcou já estão na tier list.'
                        }
                        openLabel="Abrir a página do filme"
                        poolControls={
                            <div className="relative w-full sm:w-64">
                                <Search
                                    className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                                    aria-hidden
                                />
                                <Input
                                    type="search"
                                    placeholder="Buscar nos assistidos"
                                    aria-label="Buscar filme para classificar"
                                    className="pl-9"
                                    value={query}
                                    onChange={(event) =>
                                        setQuery(event.target.value)
                                    }
                                />
                            </div>
                        }
                    />
                )}

                <TmdbCredit />
            </div>
        </>
    );
}

MoviesTiers.layout = {
    breadcrumbs: [
        { title: 'Filmes', href: movies.index() },
        { title: 'Tier list', href: movies.tiers() },
    ],
};
