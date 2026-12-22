import { Film } from 'lucide-react';
import { useState } from 'react';
import { posterUrl } from '@/lib/movies';
import { cn } from '@/lib/utils';
import type { Movie } from '@/types';

/**
 * A movie's poster from TMDB, or its title on a plain tile when it has none
 * or the image does not load.
 */
export function MoviePoster({
    movie,
    size = 'w185',
    className,
}: {
    movie: Pick<Movie, 'title' | 'poster_path'>;
    size?: 'w154' | 'w185' | 'w342';
    className?: string;
}) {
    const [failed, setFailed] = useState<string | null>(null);
    const url = posterUrl(movie.poster_path, size);

    if (url === null || failed === url) {
        return (
            <span
                className={cn(
                    'flex aspect-[2/3] flex-col items-center justify-center gap-1 overflow-hidden rounded-md border bg-muted p-1.5 text-center text-muted-foreground',
                    className,
                )}
            >
                <Film className="size-5 shrink-0" aria-hidden />
                <span className="line-clamp-3 text-[11px] leading-tight font-medium">
                    {movie.title}
                </span>
            </span>
        );
    }

    return (
        <img
            src={url}
            alt=""
            loading="lazy"
            onError={() => setFailed(url)}
            className={cn(
                'aspect-[2/3] rounded-md border bg-muted object-cover',
                className,
            )}
        />
    );
}
