import { Link } from '@inertiajs/react';
import { Crown, Film } from 'lucide-react';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { cn } from '@/lib/utils';
import movies from '@/routes/movies';

const TABS = [
    { title: 'Assistidos', href: movies.index(), icon: Film },
    { title: 'Tier list', href: movies.tiers(), icon: Crown },
];

/** The sections of the user's movies. */
export function MoviesTabs() {
    const { isCurrentUrl } = useCurrentUrl();

    return (
        <nav
            aria-label="Seções dos filmes"
            className="-mx-4 flex gap-1 overflow-x-auto overflow-y-hidden border-b px-4"
        >
            {TABS.map((tab) => {
                const active = isCurrentUrl(tab.href);

                return (
                    <Link
                        key={tab.title}
                        href={tab.href}
                        aria-current={active ? 'page' : undefined}
                        className={cn(
                            '-mb-px flex shrink-0 items-center gap-2 border-b-2 px-3 py-2 text-sm font-medium transition-colors',
                            active
                                ? 'border-primary text-foreground'
                                : 'border-transparent text-muted-foreground hover:text-foreground',
                        )}
                    >
                        <tab.icon className="size-4" aria-hidden />
                        {tab.title}
                    </Link>
                );
            })}
        </nav>
    );
}
