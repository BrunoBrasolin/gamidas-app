import { Head, Link } from '@inertiajs/react';
import {
    CheckCheck,
    HandCoins,
    Inbox,
    Landmark,
    Pencil,
    Plus,
    Receipt,
    Trash2,
    Wallet,
} from 'lucide-react';
import { ConfirmDialog } from '@/components/finance/confirm-dialog';
import { EmptyState } from '@/components/finance/empty-state';
import { FilterSelect } from '@/components/finance/filter-select';
import { ExpenseFormDialog } from '@/components/finance/expense-form-dialog';
import { ExpenseTabs } from '@/components/finance/expense-tabs';
import { Money } from '@/components/finance/money';
import { MonthNavigator } from '@/components/finance/month-navigator';
import { OccurrenceDetails } from '@/components/finance/occurrence-details';
import { PageHeader } from '@/components/finance/page-header';
import { Pagination } from '@/components/finance/pagination';
import { PaymentActions } from '@/components/finance/payment-actions';
import { StatusBadge } from '@/components/finance/status-badge';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import {
    Table,
    TableBody,
    TableCell,
    TableFooter,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { useQueryFilters } from '@/hooks/use-query-filters';
import {
    formatDate,
    formatMoney,
    formatMonth,
    formatShortDate,
} from '@/lib/format';
import { cn } from '@/lib/utils';
import bank from '@/routes/bank';
import expenses from '@/routes/expenses';
import type {
    HouseholdMonthSummary,
    Member,
    Occurrence,
    Paginated,
} from '@/types';

type Filters = {
    month: string;
    creator: number | null;
    status: 'paid' | 'pending' | 'overdue' | 'awaiting_amount' | null;
    source: 'one_off' | 'fixed' | 'temporary' | null;
};

type Props = {
    filters: Filters;
    occurrences: Paginated<Occurrence>;
    totals: {
        total_cents: number;
        paid_cents: number;
        pending_cents: number;
        members: Record<number, number>;
        awaiting_amount_count: number;
        payable_count: number;
        payable_cents: number;
        payable_total_cents: number;
    };
    summary: HouseholdMonthSummary;
    members: Member[];
    bankInboxCount: number;
};

export default function ExpensesIndex({
    filters,
    occurrences,
    totals,
    members,
    bankInboxCount,
}: Props) {
    const apply = useQueryFilters(expenses.index().url, filters);
    const hasFilters =
        filters.creator !== null ||
        filters.status !== null ||
        filters.source !== null;

    return (
        <>
            <Head title="Despesas da casa" />
            <div className="flex flex-1 flex-col gap-6 p-4">
                <PageHeader
                    title="Despesas da casa"
                    description="Contas compartilhadas, divididas pela proporção dos salários."
                >
                    <MonthNavigator
                        month={filters.month}
                        onChange={(month) => apply({ month })}
                    />
                    <Button variant="outline" asChild>
                        <Link href={bank.inbox()}>
                            <Inbox />
                            Caixa de entrada
                            {bankInboxCount > 0 && (
                                <Badge className="ml-1">{bankInboxCount}</Badge>
                            )}
                        </Link>
                    </Button>
                    <ExpenseFormDialog
                        month={filters.month}
                        trigger={
                            <Button variant="outline">
                                <Plus />
                                Nova despesa
                            </Button>
                        }
                    />
                </PageHeader>

                {bankInboxCount > 0 && (
                    <Alert>
                        <Landmark />
                        <AlertTitle>
                            {bankInboxCount === 1
                                ? '1 transação do seu banco para catalogar'
                                : `${bankInboxCount} transações do seu banco para catalogar`}
                        </AlertTitle>
                        <AlertDescription>
                            <p>
                                Compras no cartão, PIX e transferências viram
                                despesas da casa ou pessoais na{' '}
                                <Link
                                    href={bank.inbox()}
                                    className="font-medium underline underline-offset-4"
                                >
                                    caixa de entrada
                                </Link>
                                . Cadastre à mão só o que não passa pelo banco.
                            </p>
                        </AlertDescription>
                    </Alert>
                )}

                <ExpenseTabs current="month" month={filters.month} />

                <div className="grid grid-cols-2 gap-3 lg:grid-cols-4">
                    <FilterSelect
                        id="filter-creator"
                        label="Criado por"
                        value={filters.creator ?? ''}
                        onChange={(value) =>
                            apply({ creator: value ? Number(value) : null })
                        }
                        options={[
                            ['', 'Todos'],
                            ...members.map(
                                (member) =>
                                    [
                                        String(member.user_id),
                                        member.first_name,
                                    ] as [string, string],
                            ),
                        ]}
                    />
                    <FilterSelect
                        id="filter-status"
                        label="Situação"
                        value={filters.status ?? ''}
                        onChange={(value) =>
                            apply({
                                status: (value || null) as Filters['status'],
                            })
                        }
                        options={[
                            ['', 'Todas'],
                            ['pending', 'Pendentes'],
                            ['overdue', 'Vencidas'],
                            ['paid', 'Pagas'],
                            ['awaiting_amount', 'Valor a definir'],
                        ]}
                    />
                    <FilterSelect
                        id="filter-source"
                        label="Origem"
                        value={filters.source ?? ''}
                        onChange={(value) =>
                            apply({
                                source: (value || null) as Filters['source'],
                            })
                        }
                        options={[
                            ['', 'Todas'],
                            ['fixed', 'Fixas recorrentes'],
                            ['temporary', 'Extras temporárias'],
                            ['one_off', 'Avulsas'],
                        ]}
                    />
                    {hasFilters && (
                        <div className="flex items-end">
                            <Button
                                variant="ghost"
                                onClick={() =>
                                    apply({
                                        creator: null,
                                        status: null,
                                        source: null,
                                    })
                                }
                            >
                                Limpar filtros
                            </Button>
                        </div>
                    )}
                </div>

                <p className="text-xs text-muted-foreground">
                    <strong>Total</strong> é o valor da conta;{' '}
                    <strong>Parte de cada um</strong> é a responsabilidade
                    proporcional ao salário; <strong>Pagamento</strong> mostra
                    quem confirmou — sempre o membro que não cadastrou a
                    despesa.
                </p>

                {occurrences.data.length === 0 ? (
                    <EmptyState
                        icon={Receipt}
                        title={`Nenhuma despesa em ${formatMonth(filters.month)}`}
                        description={
                            hasFilters
                                ? 'Nenhuma despesa corresponde aos filtros selecionados.'
                                : 'Cadastre uma despesa avulsa ou configure despesas recorrentes.'
                        }
                    />
                ) : (
                    <>
                        <Card className="hidden py-0 md:block">
                            <CardContent className="px-0">
                                <Table>
                                    <TableHeader>
                                        <TableRow>
                                            <TableHead className="pl-4">
                                                Despesa
                                            </TableHead>
                                            <TableHead className="text-right">
                                                Total
                                            </TableHead>
                                            {members.map((member) => (
                                                <TableHead
                                                    key={member.user_id}
                                                    className="text-right"
                                                >
                                                    Parte de {member.first_name}
                                                </TableHead>
                                            ))}
                                            <TableHead>Pagamento</TableHead>
                                            <TableHead>Situação</TableHead>
                                            <TableHead className="pr-4 text-right">
                                                <span className="sr-only">
                                                    Ações
                                                </span>
                                            </TableHead>
                                        </TableRow>
                                    </TableHeader>
                                    <TableBody>
                                        {occurrences.data.map((occurrence) => (
                                            <TableRow key={occurrence.id}>
                                                <TableCell className="pl-4">
                                                    <ExpenseTitle
                                                        occurrence={occurrence}
                                                    />
                                                </TableCell>
                                                <TableCell className="text-right font-medium">
                                                    <Amount
                                                        occurrence={occurrence}
                                                    />
                                                </TableCell>
                                                {members.map((member) => (
                                                    <TableCell
                                                        key={member.user_id}
                                                        className="text-right"
                                                    >
                                                        <Money
                                                            cents={
                                                                occurrence.shares.find(
                                                                    (share) =>
                                                                        share.user_id ===
                                                                        member.user_id,
                                                                )
                                                                    ?.amount_cents ??
                                                                0
                                                            }
                                                        />
                                                    </TableCell>
                                                ))}
                                                <TableCell>
                                                    <PaymentActions
                                                        occurrence={occurrence}
                                                    />
                                                </TableCell>
                                                <TableCell>
                                                    <StatusBadge
                                                        status={
                                                            occurrence.status
                                                        }
                                                        overdue={
                                                            occurrence.is_overdue
                                                        }
                                                    />
                                                </TableCell>
                                                <TableCell className="pr-4">
                                                    <RowActions
                                                        occurrence={occurrence}
                                                        members={members}
                                                    />
                                                </TableCell>
                                            </TableRow>
                                        ))}
                                    </TableBody>
                                    <TableFooter>
                                        <TableRow>
                                            <TableCell className="pl-4">
                                                Total{' '}
                                                {hasFilters && 'filtrado '}
                                                do mês
                                                <span className="block text-xs font-normal text-muted-foreground">
                                                    Pago{' '}
                                                    <Money
                                                        cents={
                                                            totals.paid_cents
                                                        }
                                                    />{' '}
                                                    · pendente{' '}
                                                    <Money
                                                        cents={
                                                            totals.pending_cents
                                                        }
                                                    />
                                                </span>
                                            </TableCell>
                                            <TableCell className="text-right">
                                                <Money
                                                    cents={totals.total_cents}
                                                />
                                            </TableCell>
                                            {members.map((member) => (
                                                <TableCell
                                                    key={member.user_id}
                                                    className="text-right"
                                                >
                                                    <Money
                                                        cents={
                                                            totals.members[
                                                                member.user_id
                                                            ] ?? 0
                                                        }
                                                    />
                                                </TableCell>
                                            ))}
                                            <TableCell colSpan={3}>
                                                <PayAllButton
                                                    filters={filters}
                                                    totals={totals}
                                                />
                                            </TableCell>
                                        </TableRow>
                                    </TableFooter>
                                </Table>
                            </CardContent>
                        </Card>

                        <div className="space-y-3 md:hidden">
                            {occurrences.data.map((occurrence) => (
                                <Card key={occurrence.id} className="py-4">
                                    <CardContent className="space-y-3 px-4">
                                        <div className="flex items-start justify-between gap-2">
                                            <ExpenseTitle
                                                occurrence={occurrence}
                                            />
                                            <StatusBadge
                                                status={occurrence.status}
                                                overdue={occurrence.is_overdue}
                                            />
                                        </div>
                                        <dl className="grid grid-cols-2 gap-2 text-sm">
                                            <dt className="text-muted-foreground">
                                                Total
                                            </dt>
                                            <dd className="text-right font-medium">
                                                <Amount
                                                    occurrence={occurrence}
                                                />
                                            </dd>
                                            {members.map((member) => (
                                                <ShareRow
                                                    key={member.user_id}
                                                    label={`Parte de ${member.first_name}`}
                                                    cents={
                                                        occurrence.shares.find(
                                                            (share) =>
                                                                share.user_id ===
                                                                member.user_id,
                                                        )?.amount_cents ?? 0
                                                    }
                                                />
                                            ))}
                                            <dt className="text-muted-foreground">
                                                Vencimento
                                            </dt>
                                            <dd className="text-right">
                                                {formatDate(
                                                    occurrence.due_date,
                                                )}
                                            </dd>
                                        </dl>
                                        <div className="flex items-center justify-between gap-2">
                                            <PaymentActions
                                                occurrence={occurrence}
                                            />
                                            <RowActions
                                                occurrence={occurrence}
                                                members={members}
                                            />
                                        </div>
                                    </CardContent>
                                </Card>
                            ))}
                            <Card className="py-4">
                                <CardContent className="space-y-3 px-4 text-sm">
                                    <div className="flex justify-between font-medium">
                                        <span>
                                            Total {hasFilters && 'filtrado '}
                                            do mês
                                        </span>
                                        <Money cents={totals.total_cents} />
                                    </div>
                                    {members.map((member) => (
                                        <div
                                            key={member.user_id}
                                            className="flex justify-between"
                                        >
                                            <span className="text-muted-foreground">
                                                Parte de {member.first_name}
                                            </span>
                                            <Money
                                                cents={
                                                    totals.members[
                                                        member.user_id
                                                    ] ?? 0
                                                }
                                            />
                                        </div>
                                    ))}
                                    <div className="flex justify-between text-xs text-muted-foreground">
                                        <span>
                                            Pago{' '}
                                            <Money cents={totals.paid_cents} />
                                        </span>
                                        <span>
                                            Pendente{' '}
                                            <Money
                                                cents={totals.pending_cents}
                                            />
                                        </span>
                                    </div>
                                    <PayAllButton
                                        filters={filters}
                                        totals={totals}
                                        className="w-full"
                                    />
                                </CardContent>
                            </Card>
                        </div>

                        <Pagination page={occurrences} />
                    </>
                )}
            </div>
        </>
    );
}

function Amount({ occurrence }: { occurrence: Occurrence }) {
    if (occurrence.awaits_amount) {
        return (
            <span className="text-sm font-normal text-amber-700 dark:text-amber-400">
                A definir
            </span>
        );
    }

    return <Money cents={occurrence.amount_cents} />;
}

/**
 * Marks every pending expense of the month (within the filters on screen)
 * as paid at once. Only the expenses the user may confirm are included: the
 * server skips household expenses they created and months without amount.
 */
function PayAllButton({
    filters,
    totals,
    className,
}: {
    filters: Filters;
    totals: Props['totals'];
    className?: string;
}) {
    if (totals.payable_count === 0) {
        return null;
    }

    const skipped = totals.awaiting_amount_count;

    return (
        <ConfirmDialog
            method="post"
            destructive={false}
            url={expenses.payAll.url({ query: filters })}
            title="Pagar tudo?"
            description={
                <>
                    {totals.payable_count === 1
                        ? '1 despesa pendente'
                        : `${totals.payable_count} despesas pendentes`}{' '}
                    de {formatMonth(filters.month)} serão marcadas como pagas
                    por você. Sua parte nelas soma{' '}
                    <Money cents={totals.payable_cents} /> (de{' '}
                    <Money cents={totals.payable_total_cents} /> no total).
                    Despesas que você cadastrou continuam aguardando a
                    confirmação do outro membro.
                    {skipped > 0 &&
                        ` ${skipped === 1 ? '1 conta sem valor definido fica' : `${skipped} contas sem valor definido ficam`} de fora.`}
                </>
            }
            confirmLabel="Marcar como pagas"
            trigger={
                <Button size="sm" className={cn('ml-auto flex', className)}>
                    <CheckCheck />
                    Pagar tudo
                </Button>
            }
        />
    );
}

function ShareRow({ label, cents }: { label: string; cents: number }) {
    return (
        <>
            <dt className="text-muted-foreground">{label}</dt>
            <dd className="text-right">
                <Money cents={cents} />
            </dd>
        </>
    );
}

function ExpenseTitle({ occurrence }: { occurrence: Occurrence }) {
    return (
        <div className="min-w-0">
            <div className="font-medium">{occurrence.title}</div>
            <div className="mt-0.5 flex flex-wrap gap-1">
                <Badge variant="outline">{occurrence.source_label}</Badge>
                {occurrence.installment_number && (
                    <Badge variant="outline">
                        Parcela {occurrence.installment_number}/
                        {occurrence.installment_count}
                    </Badge>
                )}
                {occurrence.is_customized && (
                    <Badge variant="secondary">Ajustada no mês</Badge>
                )}
                {occurrence.bank_proof && (
                    <Badge
                        variant="outline"
                        title={`Transação de ${formatDate(occurrence.bank_proof.date)} no banco de ${occurrence.bank_proof.member}`}
                        className="border-emerald-500/60 text-emerald-700 dark:text-emerald-400"
                    >
                        <Landmark className="size-3" />
                        Extrato de {occurrence.bank_proof.member}
                    </Badge>
                )}
                {occurrence.settlement_proof && (
                    <Badge
                        variant="outline"
                        title={`Paga no acerto da casa: ${occurrence.settlement_proof.channel} de ${formatMoney(occurrence.settlement_proof.amount_cents)} em ${formatDate(occurrence.settlement_proof.date)}, no banco de ${occurrence.settlement_proof.member}`}
                        className="border-emerald-500/60 text-emerald-700 dark:text-emerald-400"
                    >
                        <HandCoins className="size-3" />
                        Acerto de{' '}
                        {formatShortDate(occurrence.settlement_proof.date)}
                    </Badge>
                )}
                {occurrence.awaits_amount && (
                    <Badge
                        variant="outline"
                        className="border-amber-500/60 text-amber-700 dark:text-amber-400"
                    >
                        Valor a definir
                    </Badge>
                )}
            </div>
        </div>
    );
}

function RowActions({
    occurrence,
    members,
}: {
    occurrence: Occurrence;
    members: Member[];
}) {
    return (
        <div className="flex items-center justify-end gap-0.5">
            <OccurrenceDetails occurrence={occurrence} members={members} />
            {occurrence.can.update && (
                <ExpenseFormDialog
                    occurrence={occurrence}
                    month={occurrence.billing_month}
                    trigger={
                        <Button
                            size="icon"
                            variant="ghost"
                            className="size-8"
                            aria-label={`Editar ${occurrence.title}`}
                        >
                            <Pencil className="size-4" />
                        </Button>
                    }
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
                    trigger={
                        <Button
                            size="icon"
                            variant="ghost"
                            className="size-8"
                            title="Mover para despesas pessoais"
                            aria-label={`Mover ${occurrence.title} para suas despesas pessoais`}
                        >
                            <Wallet className="size-4" />
                        </Button>
                    }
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
                    trigger={
                        <Button
                            size="icon"
                            variant="ghost"
                            className="size-8 text-destructive"
                            aria-label={`Remover ${occurrence.title}`}
                        >
                            <Trash2 className="size-4" />
                        </Button>
                    }
                />
            )}
        </div>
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

ExpensesIndex.layout = {
    breadcrumbs: [
        {
            title: 'Despesas da casa',
            href: expenses.index(),
        },
    ],
};
