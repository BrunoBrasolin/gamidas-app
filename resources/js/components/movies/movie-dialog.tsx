import { ExternalLink } from 'lucide-react';
import { MoviePoster } from '@/components/movies/movie-poster';
import { TierPicker } from '@/components/tiers/tier-picker';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
} from '@/components/ui/dialog';
import { markMovie, tmdbUrl, unmarkMovie } from '@/lib/movies';
import type { WatchedMovie } from '@/types';

/** One watched movie: its tier, its TMDB page and taking it off the list. */
export function MovieDialog({
    movie,
    onClose,
}: {
    /** The open movie, or null while the dialog is closed. */
    movie: WatchedMovie | null;
    onClose: () => void;
}) {
    return (
        <Dialog
            open={movie !== null}
            onOpenChange={(open) => !open && onClose()}
        >
            {movie !== null && (
                <DialogContent>
                    <div className="flex gap-4">
                        <MoviePoster movie={movie} className="w-28 shrink-0" />
                        <div className="flex min-w-0 flex-col gap-3">
                            <div className="space-y-1 pr-6">
                                <DialogTitle className="leading-snug">
                                    {movie.title}
                                </DialogTitle>
                                <DialogDescription>
                                    {[
                                        movie.original_title !== movie.title &&
                                            movie.original_title,
                                        movie.year,
                                    ]
                                        .filter(Boolean)
                                        .join(' · ') || 'Filme assistido'}
                                </DialogDescription>
                            </div>
                            <TierPicker
                                value={movie.tier}
                                onChange={(tier) => markMovie(movie, tier)}
                            />
                            <div className="mt-auto flex flex-wrap gap-2">
                                <Button variant="outline" size="sm" asChild>
                                    <a
                                        href={tmdbUrl(movie.tmdb_id)}
                                        target="_blank"
                                        rel="noopener noreferrer"
                                    >
                                        <ExternalLink />
                                        Ver no TMDB
                                    </a>
                                </Button>
                                <Button
                                    variant="ghost"
                                    size="sm"
                                    className="text-destructive"
                                    onClick={() => {
                                        onClose();
                                        unmarkMovie(movie);
                                    }}
                                >
                                    Não assisti
                                </Button>
                            </div>
                        </div>
                    </div>
                </DialogContent>
            )}
        </Dialog>
    );
}
