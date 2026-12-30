import {
    Info,
    MoreHorizontal,
    Pencil,
    RotateCcw,
    Trash2,
    Wallet,
} from 'lucide-react';
import { useRef, useState } from 'react';
import { ConfirmDialog } from '@/components/finance/confirm-dialog';
import { ExpenseFormDialog } from '@/components/finance/expense-form-dialog';
import { OccurrenceDetails } from '@/components/finance/occurrence-details';
import { ReopenPaymentDialog } from '@/components/finance/reopen-payment-dialog';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { formatMoney } from '@/lib/format';
import expenses from '@/routes/expenses';
import type { Member, Occurrence } from '@/types';

type MenuDialog = 'details' | 'edit' | 'move' | 'reopen' | 'delete';

/**
 * Everything that can be done to an expense besides paying it, each item
 * opening its dialog. Only what the server allows the viewer is listed.
 */
export function ExpenseMenu({
    occurrence,
    members,
}: {
    occurrence: Occurrence;
    members: Member[];
}) {
    const [dialog, setDialog] = useState<MenuDialog | null>(null);
    const trigger = useRef<HTMLButtonElement>(null);

    const controls = (name: MenuDialog) => ({
        open: dialog === name,
        onOpenChange: (open: boolean) => {
            setDialog(open ? name : null);

            // The dialog has no trigger of its own to give the focus back to.
            if (!open) {
                requestAnimationFrame(() => trigger.current?.focus());
            }
        },
    });

    return (
        <>
            <DropdownMenu>
                <DropdownMenuTrigger asChild>
                    <Button
                        ref={trigger}
                        size="icon"
                        variant="ghost"
                        className="size-8 shrink-0"
                        aria-label={`Ações de ${occurrence.title}`}
                    >
                        <MoreHorizontal />
                    </Button>
                </DropdownMenuTrigger>
                <DropdownMenuContent align="end" className="w-56">
                    <DropdownMenuItem onSelect={() => setDialog('details')}>
                        <Info />
                        Detalhes
                    </DropdownMenuItem>
                    {occurrence.can.update && (
                        <DropdownMenuItem onSelect={() => setDialog('edit')}>
                            <Pencil />
                            Editar
                        </DropdownMenuItem>
                    )}
                    {occurrence.payment.can_reopen && (
                        <DropdownMenuItem onSelect={() => setDialog('reopen')}>
                            <RotateCcw />
                            Reabrir pagamento
                        </DropdownMenuItem>
                    )}
                    {occurrence.can.move_to_personal && (
                        <DropdownMenuItem onSelect={() => setDialog('move')}>
                            <Wallet />
                            Mover para pessoais
                        </DropdownMenuItem>
                    )}
                    {occurrence.can.delete && (
                        <>
                            <DropdownMenuSeparator />
                            <DropdownMenuItem
                                variant="destructive"
                                onSelect={() => setDialog('delete')}
                            >
                                <Trash2 />
                                Remover
                            </DropdownMenuItem>
                        </>
                    )}
                </DropdownMenuContent>
            </DropdownMenu>

            <OccurrenceDetails
                occurrence={occurrence}
                members={members}
                {...controls('details')}
            />
            {occurrence.can.update && (
                <ExpenseFormDialog
                    occurrence={occurrence}
                    month={occurrence.billing_month}
                    {...controls('edit')}
                />
            )}
            {occurrence.payment.can_reopen && (
                <ReopenPaymentDialog
                    occurrence={occurrence}
                    {...controls('reopen')}
                />
            )}
            {occurrence.can.move_to_personal && (
                <ConfirmDialog
                    method="post"
                    destructive={false}
                    url={expenses.moveToPersonal.url(occurrence.id)}
                    title="Mover para suas despesas pessoais?"
                    description={moveToPersonalDescription(occurrence)}
                    confirmLabel="Mover para pessoais"
                    {...controls('move')}
                />
            )}
            {occurrence.can.delete && (
                <ConfirmDialog
                    url={expenses.destroy.url(occurrence.id)}
                    title="Remover despesa?"
                    description={
                        occurrence.source === 'recurring'
                            ? `“${occurrence.title}” será removida apenas deste mês e não será gerada de novo. Os demais meses não mudam.`
                            : `“${occurrence.title}” será removida. Esta ação fica registrada no histórico.`
                    }
                    confirmLabel="Remover"
                    {...controls('delete')}
                />
            )}
        </>
    );
}

/**
 * What moving a household expense to the viewer's personal finances does:
 * it leaves the split and becomes one of their expense entries, in full.
 * Only this month of a recurring expense, and only this installment, change.
 */
function moveToPersonalDescription(occurrence: Occurrence): string {
    const description = `“${occurrence.title}” sai da divisão da casa e vira um lançamento em Finanças pessoais › Despesas, com o valor inteiro (${formatMoney(occurrence.amount_cents)}). Só você vai vê-lo.`;

    if (occurrence.source === 'recurring') {
        return `${description} Só este mês muda: nos outros meses a recorrência continua na casa.`;
    }

    if (occurrence.installment_number) {
        return `${description} Só esta parcela muda: as outras continuam na casa.`;
    }

    return description;
}
