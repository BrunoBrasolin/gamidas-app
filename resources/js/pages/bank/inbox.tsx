import { Head, Link, router } from '@inertiajs/react';
import {
    AlertTriangle,
    ArrowDownLeft,
    ArrowUpRight,
    Check,
    CheckCheck,
    History,
    Inbox,
    Landmark,
    Sparkles,
    Undo2,
} from 'lucide-react';
import { useState } from 'react';
import { CatalogDialog } from '@/components/bank/catalog-dialog';
import { SelectionBar } from '@/components/bank/selection-bar';
import { ConfirmDialog } from '@/components/finance/confirm-dialog';
import { EmptyState } from '@/components/finance/empty-state';
import { FilterPanel } from '@/components/finance/filter-panel';
import { FilterSelect } from '@/components/finance/filter-select';
import { Money } from '@/components/finance/money';
import { PageHeader } from '@/components/finance/page-header';
import { Pagination } from '@/components/finance/pagination';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { useQueryFilters } from '@/hooks/use-query-filters';
import { optionLabel } from '@/lib/filters';
import {
    formatDate,
    formatMoney,
    formatMonth,
    formatShortDate,
} from '@/lib/format';
import { cn } from '@/lib/utils';
import bank from '@/routes/bank';
import expenses from '@/routes/expenses';
import personal from '@/routes/personal';
import type {
    BankDestinationEntry,
    BankDestinationExpense,
    BankTransaction,
    Paginated,
} from '@/types';

type Filters = {
    status: 'pending' | 'catalogued' | 'ignored' | 'removed' | 'all';
    account: number | null;
    channel: 'pix' | 'card' | 'transfer' | 'other' | null;
    month: string | null;
    suggestion: 'with' | 'without' | null;
};

const CHANNEL_OPTIONS: [string, string][] = [
    ['', 'Todos'],
    ['pix', 'PIX'],
    ['card', 'Cartão de crédito'],
    ['transfer', 'Transferência e boleto'],
    ['other', 'Outros'],
];

const SUGGESTION_OPTIONS: [string, string][] = [
    ['', 'Todas'],
    ['with', 'Com sugestão'],
    ['without', 'Sem sugestão'],
];

type Props = {
    filters: Filters;
    accounts: { id: number; name: string; type: 'BANK' | 'CREDIT' }[];
    transactions: Paginated<BankTransaction>;
    counts: { pending: number; removed: number };
    hasConnections: boolean;
};

export default function BankInbox({
    filters,
    accounts,
    transactions,
    counts,
    hasConnections,
}: Props) {
    const apply = useQueryFilters(bank.inbox.url(), filters);
    // Picked to be catalogued or cancelled out together; kept across filters and pages.
    const [selected, setSelected] = useState<BankTransaction[]>([]);
    const toggle = (transaction: BankTransaction) =>
        setSelected((current) =>
            current.some((other) => other.id === transaction.id)
                ? current.filter((other) => other.id !== transaction.id)
                : [...current, transaction],
        );
    const selectable = transactions.data.filter(isSelectable);
    const selectedHere = selectable.filter((transaction) =>
        selected.some((other) => other.id === transaction.id),
    ).length;
    // Adds or removes this page's transactions, keeping the other pages'.
    const togglePage = (checked: boolean) =>
        setSelected((current) => [
            ...current.filter(
                (other) =>
                    !selectable.some(
                        (transaction) => transaction.id === other.id,
                    ),
            ),
            ...(checked ? selectable : []),
        ]);
    const suggested = transactions.data.filter(
        (transaction) => transaction.suggestion !== null,
    ).length;
    const accountOptions: [string, string][] = [
        ['', 'Todas'],
        ...accounts.map((account): [string, string] => [
            String(account.id),
            shortBankName(account.name),
        ]),
    ];
    const hasFilters =
        filters.account !== null ||
        filters.channel !== null ||
        filters.month !== null ||
        filters.suggestion !== null;

    return (
        <>
            <Head title="Caixa de entrada" />
            <div className="flex flex-1 flex-col gap-6 p-4">
                <PageHeader
                    title="Caixa de entrada"
                    description="Diga o que é cada transação do banco. Marque várias para ignorar, lançar como pessoais ou compensar juntas."
                >
                    {filters.status === 'pending' && counts.pending > 0 && (
                        <CatalogOldDialog />
                    )}
                    {filters.status === 'pending' && suggested > 0 && (
                        <ConfirmDialog
                            method="post"
                            destructive={false}
                            url={bank.inbox.confirmAll.url()}
                            title="Confirmar todas as sugestões?"
                            description="Cada transação com sugestão é catalogada como sugerido (até 200 de uma vez). As sem sugestão continuam aqui. Dá para desfazer uma a uma."
                            confirmLabel="Confirmar sugestões"
                            trigger={
                                <Button>
                                    <CheckCheck />
                                    Confirmar sugestões
                                </Button>
                            }
                        />
                    )}
                </PageHeader>

                {!hasConnections ? (
                    <EmptyState
                        icon={Landmark}
                        title="Nenhum banco conectado"
                        description="Conecte sua conta e cartão pelo Open Finance para as transações chegarem aqui sozinhas."
                    >
                        <Button asChild>
                            <Link href={bank.index()}>Conectar banco</Link>
                        </Button>
                    </EmptyState>
                ) : (
                    <>
                        <FilterPanel
                            leading={
                                <nav
                                    aria-label="Situação"
                                    className="inline-flex w-fit flex-wrap rounded-lg bg-muted p-1 text-sm"
                                >
                                    {(
                                        [
                                            [
                                                'pending',
                                                `Para catalogar (${counts.pending})`,
                                            ],
                                            ['catalogued', 'Catalogadas'],
                                            ['ignored', 'Ignoradas'],
                                            ['all', 'Todas'],
                                        ] as const
                                    ).map(([status, label]) => (
                                        <button
                                            key={status}
                                            type="button"
                                            onClick={() =>
                                                apply({
                                                    status,
                                                    suggestion:
                                                        status === 'pending'
                                                            ? filters.suggestion
                                                            : null,
                                                })
                                            }
                                            aria-current={
                                                filters.status === status
                                                    ? 'page'
                                                    : undefined
                                            }
                                            className={cn(
                                                'rounded-md px-3 py-1.5 font-medium transition-colors',
                                                filters.status === status
                                                    ? 'bg-background shadow-sm'
                                                    : 'text-muted-foreground hover:text-foreground',
                                            )}
                                        >
                                            {label}
                                        </button>
                                    ))}
                                </nav>
                            }
                            filters={[
                                {
                                    name: 'Conta',
                                    value: optionLabel(
                                        accountOptions,
                                        filters.account,
                                    ),
                                    onRemove: () => apply({ account: null }),
                                },
                                {
                                    name: 'Tipo',
                                    value: optionLabel(
                                        CHANNEL_OPTIONS,
                                        filters.channel,
                                    ),
                                    onRemove: () => apply({ channel: null }),
                                },
                                {
                                    name: 'Mês',
                                    value:
                                        filters.month &&
                                        formatMonth(filters.month),
                                    onRemove: () => apply({ month: null }),
                                },
                                {
                                    name: 'Sugestão',
                                    value: optionLabel(
                                        SUGGESTION_OPTIONS,
                                        filters.suggestion,
                                    ),
                                    onRemove: () => apply({ suggestion: null }),
                                },
                            ]}
                            onClear={() =>
                                apply({
                                    account: null,
                                    channel: null,
                                    month: null,
                                    suggestion: null,
                                })
                            }
                        >
                            <FilterSelect
                                id="filter-account"
                                label="Conta"
                                value={filters.account ?? ''}
                                onChange={(value) =>
                                    apply({
                                        account: value ? Number(value) : null,
                                    })
                                }
                                options={accountOptions}
                            />
                            <FilterSelect
                                id="filter-channel"
                                label="Tipo"
                                value={filters.channel ?? ''}
                                onChange={(value) =>
                                    apply({
                                        channel: (value ||
                                            null) as Filters['channel'],
                                    })
                                }
                                options={CHANNEL_OPTIONS}
                            />
                            <div className="grid gap-1.5">
                                <Label htmlFor="filter-month">Mês</Label>
                                <Input
                                    id="filter-month"
                                    type="month"
                                    value={filters.month ?? ''}
                                    onChange={(event) =>
                                        apply({
                                            month: event.target.value || null,
                                        })
                                    }
                                />
                            </div>
                            {filters.status === 'pending' && (
                                <FilterSelect
                                    id="filter-suggestion"
                                    label="Sugestão"
                                    value={filters.suggestion ?? ''}
                                    onChange={(value) =>
                                        apply({
                                            suggestion: (value ||
                                                null) as Filters['suggestion'],
                                        })
                                    }
                                    options={SUGGESTION_OPTIONS}
                                />
                            )}
                        </FilterPanel>

                        {counts.removed > 0 && filters.status !== 'removed' && (
                            <Alert>
                                <AlertTriangle />
                                <AlertTitle>
                                    {counts.removed === 1
                                        ? '1 transação catalogada foi removida pelo banco'
                                        : `${counts.removed} transações catalogadas foram removidas pelo banco`}
                                </AlertTitle>
                                <AlertDescription>
                                    <p>
                                        As despesas criadas continuam. Confira
                                        se a compra foi cancelada ou estornada.{' '}
                                        <button
                                            type="button"
                                            className="font-medium underline underline-offset-4"
                                            onClick={() =>
                                                apply({ status: 'removed' })
                                            }
                                        >
                                            Ver transações removidas
                                        </button>
                                    </p>
                                </AlertDescription>
                            </Alert>
                        )}

                        {transactions.data.length === 0 ? (
                            <EmptyState
                                icon={Inbox}
                                title={
                                    filters.status === 'pending' && !hasFilters
                                        ? 'Tudo catalogado'
                                        : 'Nenhuma transação'
                                }
                                description={
                                    filters.status === 'pending' && !hasFilters
                                        ? 'As próximas transações dos seus bancos aparecem aqui assim que chegarem.'
                                        : 'Nenhuma transação corresponde aos filtros.'
                                }
                            />
                        ) : (
                            <div className="space-y-3">
                                {selectable.length > 1 && (
                                    <div className="flex items-center gap-3 px-4">
                                        <Checkbox
                                            id="select-page"
                                            checked={
                                                selectedHere ===
                                                selectable.length
                                                    ? true
                                                    : selectedHere > 0
                                                      ? 'indeterminate'
                                                      : false
                                            }
                                            onCheckedChange={(checked) =>
                                                togglePage(checked === true)
                                            }
                                        />
                                        <Label
                                            htmlFor="select-page"
                                            className="font-normal text-muted-foreground"
                                        >
                                            Marcar todas desta página (
                                            {selectable.length})
                                        </Label>
                                    </div>
                                )}
                                {transactions.data.map((transaction) => (
                                    <TransactionCard
                                        key={transaction.id}
                                        transaction={transaction}
                                        selected={selected.some(
                                            (other) =>
                                                other.id === transaction.id,
                                        )}
                                        onToggle={() => toggle(transaction)}
                                    />
                                ))}
                                <Pagination page={transactions} preserveState />
                            </div>
                        )}
                        <SelectionBar
                            selected={selected}
                            onClear={() => setSelected([])}
                        />
                    </>
                )}
            </div>
        </>
    );
}

/** "Nu Pagamentos S.A. - Instituição de Pagamento" is "Nu Pagamentos S.A.". */
function shortBankName(name: string): string {
    return name.split(' - ')[0];
}

/** Whether it can be picked: still in the inbox and worth something. */
function isSelectable(transaction: BankTransaction): boolean {
    return (
        transaction.review_status === 'pending' &&
        !transaction.removed &&
        transaction.amount_cents > 0
    );
}

/**
 * The bank's description without the counterparty, already shown as the name:
 * "Transferência Recebida|FULANO" becomes "Transferência Recebida".
 */
function shortDescription(transaction: BankTransaction): string {
    const name = transaction.counterparty_name?.toLowerCase();

    return transaction.description
        .split('|')
        .map((part) => part.trim())
        .filter((part) => part !== '' && part.toLowerCase() !== name)
        .join(' · ');
}

function TransactionCard({
    transaction,
    selected,
    onToggle,
}: {
    transaction: BankTransaction;
    selected: boolean;
    onToggle: () => void;
}) {
    const outgoing = transaction.direction === 'out';
    const pending = transaction.review_status === 'pending';
    const description = transaction.counterparty_name
        ? shortDescription(transaction)
        : '';
    // Without a suggestion the actions fit beside the text, under the value.
    const inline = pending && !transaction.suggestion;

    return (
        <Card
            className={cn(
                'py-4',
                transaction.removed && 'border-amber-500/60',
                selected && 'border-primary',
            )}
        >
            <CardContent className="grid grid-cols-[minmax(0,1fr)_auto] gap-3 px-4">
                <div
                    className={cn(
                        'flex min-w-0 items-start gap-3',
                        inline && 'sm:row-span-2',
                    )}
                >
                    {isSelectable(transaction) && (
                        <Checkbox
                            checked={selected}
                            onCheckedChange={onToggle}
                            aria-label={`Selecionar ${transaction.display_name}, ${formatMoney(transaction.amount_cents)}`}
                            className="mt-2.5"
                        />
                    )}
                    <span
                        className={cn(
                            'mt-0.5 flex size-8 shrink-0 items-center justify-center rounded-full',
                            outgoing
                                ? 'bg-red-500/10 text-red-600 dark:text-red-400'
                                : 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-400',
                        )}
                        aria-hidden
                    >
                        {outgoing ? (
                            <ArrowUpRight className="size-4" />
                        ) : (
                            <ArrowDownLeft className="size-4" />
                        )}
                    </span>
                    <div className="min-w-0">
                        <div className="font-medium break-words">
                            {transaction.display_name}
                        </div>
                        {description && (
                            <div className="truncate text-xs text-muted-foreground">
                                {description}
                            </div>
                        )}
                        <div className="mt-1 flex flex-wrap gap-1">
                            <Badge variant="outline">
                                {transaction.channel_label}
                            </Badge>
                            <Badge
                                variant="outline"
                                title={transaction.account.name}
                            >
                                {shortBankName(transaction.account.name)}
                            </Badge>
                            {transaction.installment_number && (
                                <Badge variant="outline">
                                    Parcela {transaction.installment_number}/
                                    {transaction.installment_count}
                                </Badge>
                            )}
                            {transaction.pending_at_bank && (
                                <Badge variant="secondary">Fatura aberta</Badge>
                            )}
                            {transaction.removed && (
                                <Badge
                                    variant="outline"
                                    className="border-amber-500/60 text-amber-700 dark:text-amber-400"
                                >
                                    Removida pelo banco
                                </Badge>
                            )}
                        </div>
                        {inline &&
                            transaction.account.type === 'CREDIT' &&
                            transaction.reference_date !== transaction.date && (
                                <p className="mt-1 text-xs text-muted-foreground">
                                    Entra na fatura que vence em{' '}
                                    {formatDate(transaction.reference_date)}.
                                </p>
                            )}
                    </div>
                </div>
                <div className="text-right">
                    <Money
                        cents={
                            outgoing
                                ? -transaction.amount_cents
                                : transaction.amount_cents
                        }
                        signed
                        className="font-semibold"
                    />
                    <div className="text-xs text-muted-foreground">
                        {formatDate(transaction.date)}
                    </div>
                </div>

                {pending ? (
                    // One picked with others is not catalogued on its own;
                    // the space stays, so the list does not jump.
                    <div
                        className={cn(
                            'col-span-2',
                            inline && 'sm:col-span-1',
                            selected && 'invisible',
                        )}
                    >
                        <PendingActions transaction={transaction} />
                    </div>
                ) : (
                    <div className="col-span-2">
                        <ReviewedRow transaction={transaction} />
                    </div>
                )}
            </CardContent>
        </Card>
    );
}

function PendingActions({ transaction }: { transaction: BankTransaction }) {
    const [processing, setProcessing] = useState<'confirm' | 'ignore' | null>(
        null,
    );

    function post(
        url: string,
        data: Record<string, string>,
        kind: 'confirm' | 'ignore',
    ) {
        router.post(url, data, {
            preserveScroll: true,
            onStart: () => setProcessing(kind),
            onFinish: () => setProcessing(null),
        });
    }

    const catalogButton = (
        <Button
            size="sm"
            variant={transaction.suggestion ? 'outline' : 'default'}
        >
            {transaction.suggestion ? 'Ajustar' : 'Catalogar'}
        </Button>
    );

    return (
        <div
            className={cn(
                'flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between',
                transaction.suggestion &&
                    'rounded-md border border-primary/30 bg-primary/5 p-2',
            )}
        >
            {transaction.suggestion && (
                <p className="flex items-start gap-2 text-sm">
                    <Sparkles
                        className="mt-0.5 size-4 shrink-0 text-primary"
                        aria-hidden
                    />
                    <span>
                        <span className="text-muted-foreground">
                            Sugestão:{' '}
                        </span>
                        <strong>{transaction.suggestion.label}</strong>
                        {transaction.suggestion.rule && (
                            <span className="block text-xs text-muted-foreground">
                                pela regra “{transaction.suggestion.rule.label}”
                                {transaction.suggestion.rule.amount_cents !==
                                    null &&
                                    ` de ${formatMoney(transaction.suggestion.rule.amount_cents)}`}
                            </span>
                        )}
                    </span>
                </p>
            )}
            <div className="ml-auto flex flex-wrap justify-end gap-2 sm:shrink-0 sm:flex-nowrap">
                {transaction.suggestion &&
                    // A settlement rule with no month adding up still needs
                    // the expenses picked in the dialog.
                    !(
                        transaction.suggestion.action === 'settlement' &&
                        transaction.suggestion.occurrence_ids.length === 0
                    ) && (
                        <Button
                            size="sm"
                            disabled={processing !== null}
                            onClick={() =>
                                post(
                                    bank.transactions.confirm.url(
                                        transaction.id,
                                    ),
                                    {},
                                    'confirm',
                                )
                            }
                        >
                            {processing === 'confirm' ? <Spinner /> : <Check />}
                            Confirmar
                        </Button>
                    )}
                <CatalogDialog
                    transaction={transaction}
                    trigger={catalogButton}
                />
                <Button
                    size="sm"
                    variant="ghost"
                    disabled={processing !== null}
                    onClick={() =>
                        post(
                            bank.transactions.catalog.url(transaction.id),
                            { action: 'ignore', remember: '0' },
                            'ignore',
                        )
                    }
                >
                    {processing === 'ignore' && <Spinner />}
                    Ignorar
                </Button>
            </div>
        </div>
    );
}

function ReviewedRow({ transaction }: { transaction: BankTransaction }) {
    const ignored = transaction.review_status === 'ignored';

    return (
        <div className="flex flex-col gap-2 border-t pt-3 text-sm sm:flex-row sm:items-center sm:justify-between">
            <div className="flex items-start gap-2">
                <Check
                    className="mt-0.5 size-4 shrink-0 text-muted-foreground"
                    aria-hidden
                />
                <span>
                    {ignored && transaction.offset.length > 0 ? (
                        <>
                            Compensada com{' '}
                            {transaction.offset.map((other, index) => (
                                <span key={other.id}>
                                    {index > 0 && ', '}“{other.display_name}”{' '}
                                    <span className="text-muted-foreground">
                                        ({formatMoney(other.amount_cents)} em{' '}
                                        {formatShortDate(other.date)})
                                    </span>
                                </span>
                            ))}
                            <span className="block text-xs text-muted-foreground">
                                Uma anula a outra: nada vira despesa.
                            </span>
                        </>
                    ) : ignored ? (
                        <>
                            Ignorada
                            {transaction.ignore_reason === 'bill_payment' &&
                                ' — pagamento de fatura: as compras já entram pelo cartão'}
                        </>
                    ) : (
                        <>
                            {transaction.catalog_label}
                            <Destination transaction={transaction} />
                        </>
                    )}
                </span>
            </div>
            <ConfirmDialog
                url={bank.transactions.reopen.url(transaction.id)}
                destructive={false}
                title="Desfazer?"
                description={undoDescription(transaction)}
                confirmLabel="Desfazer"
                trigger={
                    <Button size="sm" variant="ghost" className="self-end">
                        <Undo2 />
                        Desfazer
                    </Button>
                }
            />
        </div>
    );
}

function Destination({ transaction }: { transaction: BankTransaction }) {
    const { expense, entry, settlement, split } = transaction;

    if (split) {
        return (
            <span className="mt-0.5 block space-y-0.5">
                {split.map((part, index) => (
                    <span key={index} className="block">
                        <Money cents={part.amount_cents} />
                        {' · '}
                        {part.label}
                        {part.expense && (
                            <ExpenseDestination expense={part.expense} />
                        )}
                        {part.entry && <EntryDestination entry={part.entry} />}
                    </span>
                ))}
            </span>
        );
    }

    if (settlement) {
        return (
            <>
                {' · '}
                {settlement.count === 1
                    ? '1 despesa paga'
                    : `${settlement.count} despesas pagas`}
                {settlement.months.length > 0 && ' de '}
                {settlement.months.map((month, index) => (
                    <span key={month}>
                        {index > 0 && ', '}
                        <Link
                            href={expenses.index({ query: { month } })}
                            className="font-medium underline underline-offset-4"
                        >
                            {formatMonth(month)}
                        </Link>
                    </span>
                ))}
            </>
        );
    }

    if (expense) {
        return <ExpenseDestination expense={expense} />;
    }

    if (entry) {
        return <EntryDestination entry={entry} />;
    }

    return null;
}

function ExpenseDestination({ expense }: { expense: BankDestinationExpense }) {
    if (expense.missing) {
        return (
            <span className="text-amber-700 dark:text-amber-400">
                {' '}
                — a despesa foi removida
            </span>
        );
    }

    return (
        <>
            {' · '}
            <Link
                href={expenses.index({
                    query: { month: expense.billing_month },
                })}
                className="font-medium underline underline-offset-4"
            >
                {expense.title}
            </Link>{' '}
            <span className="text-muted-foreground">
                ({formatMonth(expense.billing_month)}
                {expense.status === 'paid' ? ', paga' : ', pendente'})
            </span>
        </>
    );
}

function EntryDestination({ entry }: { entry: BankDestinationEntry }) {
    if (entry.missing) {
        return (
            <span className="text-amber-700 dark:text-amber-400">
                {' '}
                — o lançamento foi removido
            </span>
        );
    }

    return (
        <>
            {' · '}
            <Link
                href={personal.transactions.index(entry.slug, {
                    query: { month: entry.month },
                })}
                className="font-medium underline underline-offset-4"
            >
                {entry.title}
            </Link>{' '}
            <span className="text-muted-foreground">
                ({formatMonth(entry.month)})
            </span>
        </>
    );
}

function undoDescription(transaction: BankTransaction): string {
    if (transaction.offset.length === 1) {
        return `Esta transação e “${transaction.offset[0].display_name}” deixam de se anular e voltam as duas para a caixa de entrada.`;
    }

    if (transaction.offset.length > 1) {
        return `As ${transaction.offset.length + 1} transações compensadas juntas deixam de se anular e voltam todas para a caixa de entrada.`;
    }

    switch (transaction.catalog_type) {
        case 'household':
            return 'A despesa criada a partir desta transação é removida (se ainda estiver pendente) e a transação volta para a caixa de entrada.';
        case 'personal':
        case 'income':
        case 'investment':
            return 'O lançamento pessoal criado a partir desta transação é excluído e a transação volta para a caixa de entrada.';
        case 'linked':
            return 'A transação é desvinculada da despesa e volta para a caixa de entrada. O valor e o pagamento da despesa não mudam.';
        case 'split':
            return 'Cada parte é desfeita: as despesas da casa criadas são removidas (se ainda pendentes), os lançamentos pessoais são excluídos e as despesas existentes só são desvinculadas, sem mudar valor nem pagamento. A transação volta para a caixa de entrada.';
        case 'settlement':
            return 'As despesas pagas por este acerto voltam a ficar pendentes (as que o outro membro também acertou pelo banco dele continuam pagas) e a transação volta para a caixa de entrada.';
        default:
            return 'A transação volta para a caixa de entrada.';
    }
}

BankInbox.layout = {
    breadcrumbs: [
        {
            title: 'Caixa de entrada',
            href: bank.inbox(),
        },
    ],
};

/** "YYYY-MM" of the current month, in the browser's clock. */
function currentMonth(): string {
    const now = new Date();

    return `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}`;
}

/**
 * Clears the backlog: everything that counts before the chosen month gets its
 * suggestion or, without one, a personal entry with the transaction's name.
 */
function CatalogOldDialog() {
    const [open, setOpen] = useState(false);
    const [before, setBefore] = useState(currentMonth);
    const [processing, setProcessing] = useState(false);

    function submit() {
        router.post(
            bank.inbox.catalogOld.url(),
            { before },
            {
                preserveScroll: true,
                onStart: () => setProcessing(true),
                onSuccess: () => setOpen(false),
                onFinish: () => setProcessing(false),
            },
        );
    }

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                <Button variant="outline">
                    <History />
                    Lançar antigas
                </Button>
            </DialogTrigger>
            <DialogContent>
                <DialogTitle>Lançar as transações antigas?</DialogTitle>
                <DialogDescription asChild>
                    <div className="grid gap-2">
                        <p>
                            Cada transação pendente que conta antes do mês
                            escolhido é catalogada de uma vez: com a sugestão,
                            quando há; senão, com o próprio nome — saída vira
                            despesa pessoal, entrada vira receita e aplicação
                            vira investimento (resgates são ignorados). Nenhuma
                            regra é criada.
                        </p>
                        <p>
                            Compras no cartão contam pelo vencimento da fatura:
                            uma compra de 25/10 que vence em 10/11 continua na
                            caixa se você escolher novembro. Até 300 por vez; dá
                            para desfazer uma a uma.
                        </p>
                    </div>
                </DialogDescription>
                <div className="grid gap-1.5">
                    <Label htmlFor="catalog-old-before">Lançar antes de</Label>
                    <Input
                        id="catalog-old-before"
                        type="month"
                        value={before}
                        onChange={(event) => setBefore(event.target.value)}
                    />
                </div>
                <DialogFooter className="gap-2">
                    <DialogClose asChild>
                        <Button variant="secondary">Cancelar</Button>
                    </DialogClose>
                    <Button
                        disabled={processing || before === ''}
                        onClick={submit}
                    >
                        {processing && <Spinner />}
                        Lançar antigas
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
