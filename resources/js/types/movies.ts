import type { Tier } from './tiers';

/** What identifies a movie, as TMDB has it. */
export type Movie = {
    tmdb_id: number;
    title: string;
    original_title: string | null;
    year: number | null;
    /** TMDB image path ("/abc.jpg"). */
    poster_path: string | null;
};

/** A movie the user marked as watched; without a tier it waits to be ranked. */
export type WatchedMovie = Movie & { tier: Tier | null };

/** A movie found on TMDB or in the household's Jellyfin history. */
export type FoundMovie = Movie & {
    overview: string | null;
    /** Who finished it on Jellyfin. */
    viewers?: string[];
};

/** A movie on a shared tier list. */
export type PublicMovie = Pick<
    Movie,
    'tmdb_id' | 'title' | 'year' | 'poster_path'
>;
