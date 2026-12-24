import { Head, Link } from '@inertiajs/react';
import { Plus, Scale } from 'lucide-react';
import { DecisionBalance } from '@/components/decisions/decision-balance';
import { DecisionFormDialog } from '@/components/decisions/decision-form-dialog';
import { EmptyState } from '@/components/finance/empty-state';
import { PageHeader } from '@/components/finance/page-header';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { formatDateTime } from '@/lib/format';
import decisions from '@/routes/decisions';
import type { DecisionSummary } from '@/types';

export default function DecisionsIndex({
    decisions: list,
}: {
    decisions: DecisionSummary[];
}) {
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
                        {list.map((decision) => (
                            <li key={decision.id}>
                                <Link
                                    href={decisions.show(decision.id)}
                                    prefetch
                                    className="block h-full rounded-xl outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50"
                                >
                                    <Card className="h-full transition-colors hover:bg-accent/50">
                                        <CardContent className="flex h-full flex-col gap-4">
                                            <div className="space-y-1">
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
