import { Head } from '@inertiajs/react';
import { Pencil, Trash2 } from 'lucide-react';
import { DecisionBalance } from '@/components/decisions/decision-balance';
import { DecisionFormDialog } from '@/components/decisions/decision-form-dialog';
import { DecisionTree } from '@/components/decisions/decision-tree';
import { ConfirmDialog } from '@/components/finance/confirm-dialog';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { formatDateTime } from '@/lib/format';
import decisions from '@/routes/decisions';
import type { Decision } from '@/types';

export default function DecisionDetails({ decision }: { decision: Decision }) {
    const pros = decision.items.filter((item) => item.side === 'pro').length;
    const cons = decision.items.length - pros;

    return (
        <>
            <Head title={decision.title} />
            <div className="flex flex-1 flex-col gap-4 p-4 pb-12">
                <div className="flex justify-end gap-2">
                    <DecisionFormDialog
                        decision={decision}
                        trigger={
                            <Button variant="outline">
                                <Pencil />
                                Renomear
                            </Button>
                        }
                    />
                    <ConfirmDialog
                        trigger={
                            <Button
                                variant="ghost"
                                size="icon"
                                aria-label="Excluir decisão"
                            >
                                <Trash2 />
                            </Button>
                        }
                        title="Excluir decisão?"
                        description={`“${decision.title}” será removida, com todos os prós e contras.`}
                        confirmLabel="Excluir"
                        url={decisions.destroy.url(decision.id)}
                    />
                </div>

                <DecisionTree decision={decision}>
                    <Card className="py-5">
                        <CardContent className="space-y-4 px-5">
                            <div className="space-y-1 text-center">
                                <h1 className="text-xl font-semibold tracking-tight text-balance wrap-anywhere">
                                    {decision.title}
                                </h1>
                                <p className="text-xs text-muted-foreground">
                                    {[
                                        decision.created_by &&
                                            `por ${decision.created_by}`,
                                        decision.created_at &&
                                            `criada em ${formatDateTime(decision.created_at)}`,
                                    ]
                                        .filter(Boolean)
                                        .join(' · ')}
                                </p>
                            </div>
                            <DecisionBalance pros={pros} cons={cons} />
                        </CardContent>
                    </Card>
                </DecisionTree>
            </div>
        </>
    );
}

DecisionDetails.layout = {
    breadcrumbs: [
        { title: 'Decisões', href: decisions.index() },
        { title: 'Prós e contras', href: decisions.index() },
    ],
};
