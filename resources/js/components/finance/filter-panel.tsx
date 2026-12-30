import { ChevronDown, ListFilter, X } from 'lucide-react';
import type { ReactNode } from 'react';
import { useId, useState } from 'react';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';

type PanelFilter = {
    /** What the filter is about ("Conta"). */
    name: string;
    /** What it is set to ("Cartão Nubank"), or null when not in use. */
    value: string | null;
    onRemove: () => void;
};

/**
 * Keeps a page's filters behind a "Filtrar" button. The ones in use stay
 * visible as chips even while it is closed, so a filtered list never looks
 * like the whole one, and each chip removes its filter.
 */
export function FilterPanel({
    filters,
    onClear,
    leading,
    children,
}: {
    filters: PanelFilter[];
    onClear: () => void;
    /** What shares the line with the button, such as the page's tabs. */
    leading?: ReactNode;
    children: ReactNode;
}) {
    const [open, setOpen] = useState(false);
    const panelId = useId();
    const active = filters.filter((filter) => filter.value !== null);

    return (
        <div>
            <div className="flex flex-wrap items-center gap-2">
                {leading}
                <Button
                    variant="outline"
                    aria-expanded={open}
                    aria-controls={panelId}
                    onClick={() => setOpen(!open)}
                >
                    <ListFilter />
                    Filtrar
                    <ChevronDown
                        className={cn(
                            'transition-transform',
                            open && 'rotate-180',
                        )}
                        aria-hidden
                    />
                </Button>
                {active.map((filter) => (
                    <button
                        key={filter.name}
                        type="button"
                        onClick={filter.onRemove}
                        aria-label={`Remover filtro ${filter.name}: ${filter.value}`}
                        className="inline-flex h-9 max-w-full items-center gap-1.5 rounded-md bg-muted px-3 text-sm outline-none hover:bg-muted/70 focus-visible:ring-[3px] focus-visible:ring-ring/50"
                    >
                        <span className="truncate">
                            <span className="text-muted-foreground">
                                {filter.name}:
                            </span>{' '}
                            {filter.value}
                        </span>
                        <X className="size-3.5 shrink-0" aria-hidden />
                    </button>
                ))}
                {active.length > 1 && (
                    <Button variant="ghost" onClick={onClear}>
                        Limpar filtros
                    </Button>
                )}
            </div>
            <div
                id={panelId}
                className={cn(
                    'mt-3 grid grid-cols-2 gap-3 lg:grid-cols-4',
                    !open && 'hidden',
                )}
            >
                {children}
            </div>
        </div>
    );
}
