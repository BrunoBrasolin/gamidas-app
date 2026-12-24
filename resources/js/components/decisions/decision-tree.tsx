import { Form, router } from '@inertiajs/react';
import { GripVertical, Pencil, Plus } from 'lucide-react';
import type { ComponentProps, ReactNode } from 'react';
import { useRef, useState } from 'react';
import { DecisionItemDialog } from '@/components/decisions/decision-item-dialog';
import { useDragOrder } from '@/components/decisions/use-drag-order';
import { FormField } from '@/components/finance/form-field';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { MAX_COMMENT, MAX_TITLE, SIDES } from '@/lib/decisions';
import { capitalize } from '@/lib/format';
import { cn } from '@/lib/utils';
import decisions from '@/routes/decisions';
import type { Decision, DecisionItem, DecisionSide } from '@/types';

/** Not --border: some themes paint it as dark as the page. */
const LINE = 'border-muted-foreground/40';

/**
 * The decision as a tree: the root (its name) splits into the pros, which
 * branch out to the left, and the cons, to the right. When there is no room
 * for both, the sides are stacked and every branch grows to the right.
 */
export function DecisionTree({
    decision,
    children,
}: {
    decision: Decision;
    /** The root of the tree. */
    children: ReactNode;
}) {
    return (
        <div className="@container mx-auto w-full max-w-6xl">
            <div className="mx-auto max-w-xl">{children}</div>

            {/* As wide as the distance between the centers of the two headers. */}
            <div
                className="relative mx-auto hidden h-12 w-80 @4xl:block"
                aria-hidden
            >
                <span
                    className={cn(
                        'absolute top-0 left-1/2 -ml-px h-5 border-l-2',
                        LINE,
                    )}
                />
                <span
                    className={cn(
                        'absolute inset-x-0 top-5 bottom-0 rounded-t-2xl border-2 border-b-0',
                        LINE,
                    )}
                />
            </div>

            <div className="mt-8 grid gap-10 @4xl:mt-0 @4xl:grid-cols-2 @4xl:gap-24">
                {(['pro', 'con'] as const).map((side) => (
                    <Side
                        key={side}
                        side={side}
                        decisionId={decision.id}
                        items={decision.items.filter(
                            (item) => item.side === side,
                        )}
                    />
                ))}
            </div>
        </div>
    );
}

function Side({
    side,
    decisionId,
    items,
}: {
    side: DecisionSide;
    decisionId: number;
    items: DecisionItem[];
}) {
    const { icon: Icon, header, plural } = SIDES[side];
    const mirrored = side === 'pro';
    const { order, dragging, itemProps, handleProps } = useDragOrder(
        items.map((item) => item.id),
        (ids) =>
            router
                .optimistic<{ decision: Decision }>(({ decision }) => ({
                    decision: {
                        ...decision,
                        items: [
                            ...decision.items.filter(
                                (item) => !ids.includes(item.id),
                            ),
                            ...ids.flatMap(
                                (id) =>
                                    decision.items.find(
                                        (item) => item.id === id,
                                    ) ?? [],
                            ),
                        ],
                    },
                }))
                .put(
                    decisions.items.order.url(decisionId),
                    { ids },
                    { preserveScroll: true, preserveState: true },
                ),
    );
    const sorted = order.flatMap(
        (id) => items.find((item) => item.id === id) ?? [],
    );

    return (
        <section aria-labelledby={`side-${side}`} className="min-w-0">
            <div
                className={cn(
                    'flex h-20 items-center justify-center gap-3 rounded-lg bg-linear-to-r text-white shadow-lg @4xl:w-56',
                    header,
                    mirrored && '@4xl:ml-auto',
                )}
            >
                <Icon className="size-6" aria-hidden />
                <h2
                    id={`side-${side}`}
                    className="text-2xl font-semibold tracking-wide"
                >
                    {capitalize(plural)}
                </h2>
                <span className="min-w-7 rounded-full bg-black/20 px-2 py-0.5 text-center text-sm font-semibold tabular-nums">
                    {items.length}
                </span>
            </div>

            {/* The trunk leaves from the middle of the header. */}
            <ul
                className={cn(
                    'ml-6',
                    mirrored ? '@4xl:mr-28 @4xl:ml-0' : '@4xl:ml-28',
                )}
            >
                {sorted.map((item) => (
                    <Branch
                        key={item.id}
                        mirrored={mirrored}
                        {...itemProps(item.id)}
                        className={cn(
                            'select-none',
                            dragging !== null && 'cursor-grabbing',
                        )}
                    >
                        <div
                            className={cn(
                                'flex items-start rounded-md',
                                mirrored && '@4xl:flex-row-reverse',
                                dragging === item.id &&
                                    'bg-accent ring-2 ring-ring',
                            )}
                        >
                            <DecisionItemDialog
                                decisionId={decisionId}
                                item={item}
                                trigger={<ItemButton item={item} />}
                            />
                            {items.length > 1 && (
                                <button
                                    type="button"
                                    {...handleProps(item.id)}
                                    aria-label={`Mover ${item.title} (use as setas)`}
                                    title="Arraste para mudar a ordem"
                                    className="shrink-0 cursor-grab touch-none rounded-md p-2 text-muted-foreground/60 outline-none hover:text-foreground focus-visible:ring-[3px] focus-visible:ring-ring/50 active:cursor-grabbing"
                                >
                                    <GripVertical
                                        className="size-4"
                                        aria-hidden
                                    />
                                </button>
                            )}
                        </div>
                    </Branch>
                ))}
                <AddItem
                    side={side}
                    decisionId={decisionId}
                    mirrored={mirrored}
                />
            </ul>
        </section>
    );
}

/** One line out of the trunk; the last one ends the trunk with a curve. */
function Branch({
    mirrored,
    last = false,
    className,
    children,
    ...props
}: ComponentProps<'li'> & {
    mirrored: boolean;
    last?: boolean;
}) {
    return (
        <li
            {...props}
            className={cn(
                'group/branch relative pt-6 pl-12 duration-300 motion-safe:animate-in motion-safe:fade-in',
                mirrored && '@4xl:pr-12 @4xl:pl-0 @4xl:text-right',
                className,
            )}
        >
            <span
                className={cn(
                    'pointer-events-none absolute top-0 left-0 h-10 w-8 border-b-2 border-l-2',
                    LINE,
                    last && 'rounded-bl-2xl',
                    mirrored &&
                        '@4xl:right-0 @4xl:left-auto @4xl:border-r-2 @4xl:border-l-0',
                    mirrored &&
                        last &&
                        '@4xl:rounded-br-2xl @4xl:rounded-bl-none',
                )}
                aria-hidden
            />
            {!last && (
                <span
                    className={cn(
                        'pointer-events-none absolute top-10 bottom-0 left-0 border-l-2',
                        LINE,
                        mirrored && '@4xl:right-0 @4xl:left-auto',
                    )}
                    aria-hidden
                />
            )}
            {children}
        </li>
    );
}

/** Where the dot of a branch sits, at the end of its line. */
function dotPosition(mirrored: boolean) {
    return cn('absolute left-8', mirrored && '@4xl:right-8 @4xl:left-auto');
}

function ItemButton({
    item,
    ...props
}: { item: DecisionItem } & ComponentProps<'button'>) {
    const mirrored = item.side === 'pro';

    return (
        <button
            type="button"
            className={cn(
                'flex min-w-0 flex-1 items-start gap-2 rounded-md px-3 py-1.5 text-left transition-colors outline-none hover:bg-accent focus-visible:ring-[3px] focus-visible:ring-ring/50',
                mirrored && '@4xl:flex-row-reverse @4xl:text-right',
            )}
            {...props}
        >
            <span
                className={cn(
                    'top-8 size-3.5 rounded-full ring-4 transition-shadow group-hover/branch:ring-8',
                    SIDES[item.side].dot,
                    dotPosition(mirrored),
                )}
                aria-hidden
            />
            <span className="min-w-0 flex-1">
                <span className="block text-sm leading-5 font-medium wrap-anywhere">
                    {item.title}
                </span>
                {item.comment && (
                    <span className="mt-0.5 block text-sm wrap-anywhere whitespace-pre-line text-muted-foreground">
                        {item.comment}
                    </span>
                )}
            </span>
            <Pencil
                className="mt-0.5 size-3.5 shrink-0 text-muted-foreground opacity-0 transition-opacity group-focus-within/branch:opacity-100 group-hover/branch:opacity-100 pointer-coarse:opacity-60"
                aria-hidden
            />
            <span className="sr-only">Editar</span>
        </button>
    );
}

/** The tip of the trunk: a button that becomes the form of a new item. */
function AddItem({
    side,
    decisionId,
    mirrored,
}: {
    side: DecisionSide;
    decisionId: number;
    mirrored: boolean;
}) {
    const [open, setOpen] = useState(false);
    const title = useRef<HTMLInputElement>(null);
    const { singular, dot } = SIDES[side];

    if (!open) {
        return (
            <Branch mirrored={mirrored} last>
                <button
                    type="button"
                    onClick={() => setOpen(true)}
                    className="rounded-md px-3 py-1.5 text-sm leading-5 text-muted-foreground transition-colors outline-none hover:text-foreground focus-visible:ring-[3px] focus-visible:ring-ring/50"
                >
                    <span
                        className={cn(
                            'top-[27px] flex size-6 items-center justify-center rounded-full border-2 border-dashed border-muted-foreground/60 bg-background transition-colors group-hover/branch:border-foreground',
                            dotPosition(mirrored),
                        )}
                        aria-hidden
                    >
                        <Plus className="size-3.5" />
                    </span>
                    <span className={cn('ml-1', mirrored && '@4xl:mr-1')}>
                        Adicionar {singular}
                    </span>
                </button>
            </Branch>
        );
    }

    return (
        <Branch mirrored={mirrored} last>
            <span
                className={cn(
                    'top-8 size-3.5 rounded-full ring-4',
                    dot,
                    dotPosition(mirrored),
                )}
                aria-hidden
            />
            <Form
                {...decisions.items.store.form(decisionId)}
                options={{ preserveScroll: true }}
                resetOnSuccess
                // Stays open, ready for the next one.
                onSuccess={() => title.current?.focus()}
                onKeyDown={(event) => {
                    if (event.key === 'Escape') {
                        setOpen(false);
                    }
                }}
                className={cn(
                    'ml-3 grid gap-3 rounded-lg border bg-card p-3 text-left text-card-foreground shadow-sm',
                    mirrored && '@4xl:mr-3 @4xl:ml-0',
                )}
            >
                {({ errors, processing }) => (
                    <>
                        <input type="hidden" name="side" value={side} />
                        <FormField
                            id={`new-${side}-title`}
                            label="Título"
                            error={errors.title ?? errors.side}
                        >
                            <Input
                                ref={title}
                                id={`new-${side}-title`}
                                name="title"
                                required
                                maxLength={MAX_TITLE}
                                autoFocus
                                autoComplete="off"
                            />
                        </FormField>
                        <FormField
                            id={`new-${side}-comment`}
                            label="Comentário (opcional)"
                            error={errors.comment}
                        >
                            <Textarea
                                id={`new-${side}-comment`}
                                name="comment"
                                maxLength={MAX_COMMENT}
                                className="max-h-60"
                            />
                        </FormField>
                        <div className="flex justify-end gap-2">
                            <Button
                                type="button"
                                size="sm"
                                variant="ghost"
                                onClick={() => setOpen(false)}
                            >
                                Fechar
                            </Button>
                            <Button
                                type="submit"
                                size="sm"
                                disabled={processing}
                            >
                                {processing ? <Spinner /> : <Plus />}
                                Adicionar
                            </Button>
                        </div>
                    </>
                )}
            </Form>
        </Branch>
    );
}
