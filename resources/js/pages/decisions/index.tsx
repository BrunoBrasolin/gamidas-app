import { Head, Link, router } from '@inertiajs/react';
import { GripVertical, Plus, Scale } from 'lucide-react';
import { DecisionBalance } from '@/components/decisions/decision-balance';
import { DecisionFormDialog } from '@/components/decisions/decision-form-dialog';
import { useDragOrder } from '@/components/decisions/use-drag-order';
import { EmptyState } from '@/components/finance/empty-state';
import { PageHeader } from '@/components/finance/page-header';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { formatDateTime } from '@/lib/format';
import { cn } from '@/lib/utils';
import decisions from '@/routes/decisions';
import type { DecisionSummary } from '@/types';

export default function DecisionsIndex({
    decisions: list,
}: {
    decisions: DecisionSummary[];
}) {
    const { order, dragging, itemProps, handleProps } = useDragOrder(
        list.map((decision) => decision.id),
        (ids) =>
            router
                .optimistic<{ decisions: DecisionSummary[] }>((props) => ({
                    decisions: ids.flatMap(
                        (id) =>
                            props.decisions.find((item) => item.id === id) ??
                            [],
                    ),
                }))
                .put(
                    decisions.order.url(),
                    { ids },
                    { preserveScroll: true, preserveState: true },
                ),
    );
    const sorted = order.flatMap(
        (id) => list.find((decision) => decision.id === id) ?? [],
    );

    const create = (
        <DecisionFormDialog
            trigger={
                <Button>
                    <Plus />
                    Nova decisão
                </Button>
            }
        />
    );

    return (
        <>
            <Head title="Decisões" />
            <div className="flex flex-1 flex-col gap-6 p-4">
                <PageHeader
                    title="Decisões"
                    description="Em dúvida? Coloque os prós e contras lado a lado. Todos da casa veem e podem contribuir."
                >
                    {list.length > 0 && create}
                </PageHeader>

                {list.length === 0 ? (
                    <EmptyState
                        icon={Scale}
                        title="Nenhuma decisão ainda"
                        description="Crie uma decisão e liste o que pesa a favor e o que pesa contra."
                    >
                        {create}
                    </EmptyState>
                ) : (
                    <ul className="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
                        {sorted.map((decision) => (
                            <li
                                key={decision.id}
                                {...itemProps(decision.id)}
                                className={cn(
                                    'relative rounded-xl transition-[scale,box-shadow] select-none',
                                    dragging !== null && 'cursor-grabbing',
                                    dragging === decision.id &&
                                        'z-10 scale-[1.02] opacity-90 shadow-lg ring-2 ring-ring',
                                )}
                            >
                                <Link
                                    href={decisions.show(decision.id)}
                                    prefetch
                                    draggable={false}
                                    className="block h-full rounded-xl outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50"
                                >
                                    <Card className="h-full transition-colors hover:bg-accent/50">
                                        <CardContent className="flex h-full flex-col gap-4">
                                            <div className="space-y-1 pr-8">
                                                <h2 className="font-medium wrap-anywhere">
                                                    {decision.title}
                                                </h2>
                                                <p className="text-xs text-muted-foreground">
                                                    {[
                                                        decision.created_by &&
                                                            `por ${decision.created_by}`,
                                                        decision.updated_at &&
                                                            `atualizada em ${formatDateTime(decision.updated_at)}`,
                                                    ]
                                                        .filter(Boolean)
                                                        .join(' · ')}
                                                </p>
                                            </div>
                                            <DecisionBalance
                                                pros={decision.pros_count}
                                                cons={decision.cons_count}
                                                className="mt-auto"
                                            />
                                        </CardContent>
                                    </Card>
                                </Link>
                                {list.length > 1 && (
                                    <button
                                        type="button"
                                        {...handleProps(decision.id)}
                                        aria-label={`Mover ${decision.title} (use as setas)`}
                                        title="Arraste para mudar a ordem"
                                        className="absolute top-3 right-2 cursor-grab touch-none rounded-md p-2 text-muted-foreground outline-none hover:text-foreground focus-visible:ring-[3px] focus-visible:ring-ring/50 active:cursor-grabbing"
                                    >
                                        <GripVertical
                                            className="size-4"
                                            aria-hidden
                                        />
                                    </button>
                                )}
                            </li>
                        ))}
                    </ul>
                )}
            </div>
        </>
    );
}

DecisionsIndex.layout = {
    breadcrumbs: [{ title: 'Decisões', href: decisions.index() }],
};
