import { Link, usePage } from '@inertiajs/react';
import { ChevronRight, HandCoins, Undo2 } from 'lucide-react';
import { ConfirmDialog } from '@/components/finance/confirm-dialog';
import { Money } from '@/components/finance/money';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { formatDate, formatMoney, formatMonth } from '@/lib/format';
import expenses from '@/routes/expenses';
import type { HouseholdBalance } from '@/types';

/** Nothing owed, settled or left open: there is nothing to tell. */
function isEmpty(balance: HouseholdBalance): boolean {
    return (
        balance.count === 0 &&
        balance.settlements.length === 0 &&
        balance.earlier.length === 0
    );
}

/** Who pays how much to whom. */
function BalanceHeadline({ balance }: { balance: HouseholdBalance }) {
    const { partner, net_cents: net } = balance;

    if (balance.count === 0) {
        return balance.settlements.length > 0
            ? 'Tudo acertado'
            : 'Nada em aberto';
    }

    if (net > 0) {
        return (
            <>
                Você paga <Money cents={net} /> para {partner.first_name}
            </>
        );
    }

    if (net < 0) {
        return (
            <>
                {partner.first_name} paga <Money cents={-net} /> para você
            </>
        );
    }

    return 'Vocês estão quites';
}

/**
 * The balance in one line, for the dashboard: the whole card leads to the
 * month's expenses, where it is explained and settled.
 */
export function BalanceSummary({ balance }: { balance: HouseholdBalance }) {
    if (isEmpty(balance)) {
        return null;
    }

    return (
        <Link
            href={expenses.index({ query: { month: balance.month } })}
            className="flex items-center gap-3 rounded-xl border bg-card p-4 text-card-foreground shadow-sm outline-none hover:bg-muted/50 focus-visible:ring-[3px] focus-visible:ring-ring/50"
        >
            <HandCoins
                className="size-5 shrink-0 text-muted-foreground"
                aria-hidden
            />
            <span className="min-w-0 flex-1">
                <span className="block text-sm text-muted-foreground">
                    Saldo entre vocês em {formatMonth(balance.month)}
                </span>
                <span className="block text-lg font-semibold tracking-tight">
                    <BalanceHeadline balance={balance} />
                </span>
                {balance.earlier.length > 0 && (
                    <span className="block text-xs text-amber-700 dark:text-amber-400">
                        Também em aberto:{' '}
                        {balance.earlier
                            .map((earlier) => formatMonth(earlier.month))
                            .join(', ')}
                    </span>
                )}
            </span>
            <ChevronRight
                className="size-4 shrink-0 text-muted-foreground"
                aria-hidden
            />
        </Link>
    );
}

/**
 * What the two members owe each other in the month, netted into a single
 * amount, and the button that settles it. Only who owes the difference may
 * register the settlement; the server enforces it.
 */
export function BalanceCard({ balance }: { balance: HouseholdBalance }) {
    const { errors } = usePage().props;
    const {
        partner,
        net_cents: net,
        owed_by_me_cents: mine,
        owed_to_me_cents: theirs,
    } = balance;
    const month = formatMonth(balance.month);

    if (isEmpty(balance)) {
        return null;
    }

    return (
        <Card className="py-4">
            <CardContent className="space-y-3 px-4">
                <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div className="min-w-0 space-y-1">
                        <h2 className="text-sm text-muted-foreground">
                            Saldo entre vocês em {month}
                        </h2>
                        <p className="text-xl font-semibold tracking-tight">
                            <BalanceHeadline balance={balance} />
                        </p>
                        {balance.count > 0 && (
                            <p className="text-sm text-muted-foreground">
                                Sua parte nas contas de {partner.first_name}:{' '}
                                <Money cents={mine} /> · parte de{' '}
                                {partner.first_name} nas suas:{' '}
                                <Money cents={theirs} />
                            </p>
                        )}
                        {balance.awaiting_amount_count > 0 && (
                            <p className="text-xs text-amber-700 dark:text-amber-400">
                                {balance.awaiting_amount_count === 1
                                    ? '1 conta ainda sem valor fica de fora.'
                                    : `${balance.awaiting_amount_count} contas ainda sem valor ficam de fora.`}
                            </p>
                        )}
                    </div>
                    {balance.can_settle && (
                        <ConfirmDialog
                            method="post"
                            destructive={false}
                            url={expenses.settlements.store.url({
                                query: {
                                    month: balance.month,
                                    net_cents: net,
                                },
                            })}
                            title={
                                net > 0
                                    ? `Você pagou ${formatMoney(net)} para ${partner.first_name}?`
                                    : 'Registrar o acerto?'
                            }
                            description={
                                <>
                                    {balance.count === 1
                                        ? 'A despesa pendente'
                                        : `As ${balance.count} despesas pendentes`}{' '}
                                    de {month}, as suas e as de{' '}
                                    {partner.first_name},{' '}
                                    {balance.count === 1
                                        ? 'fica paga'
                                        : 'ficam pagas'}{' '}
                                    de uma vez. Quando o PIX aparecer na caixa
                                    de entrada, é só confirmar a sugestão: ele é
                                    vinculado a este acerto, sem pagar de novo.
                                </>
                            }
                            confirmLabel="Registrar acerto"
                            trigger={
                                <Button className="shrink-0">
                                    <HandCoins />
                                    Registrar acerto
                                </Button>
                            }
                        />
                    )}
                    {balance.count > 0 && !balance.can_settle && (
                        <p className="text-xs text-muted-foreground sm:max-w-64 sm:text-right">
                            Quem paga a diferença registra o acerto. Se o PIX de{' '}
                            {partner.first_name} cair no seu banco, confirme-o
                            na caixa de entrada.
                        </p>
                    )}
                </div>

                {errors.settlement && (
                    <p
                        role="alert"
                        className="text-sm text-red-600 dark:text-red-400"
                    >
                        {errors.settlement}
                    </p>
                )}

                {balance.settlements.map((settlement) => (
                    <div
                        key={settlement.id}
                        className="flex flex-wrap items-center justify-between gap-2 border-t pt-3 text-sm"
                    >
                        <span>
                            {settlement.amount_cents === 0 ? (
                                'As partes se anularam'
                            ) : settlement.paid_by_me ? (
                                <>
                                    Você pagou{' '}
                                    <Money cents={settlement.amount_cents} />{' '}
                                    para {partner.first_name}
                                </>
                            ) : (
                                <>
                                    {partner.first_name} pagou{' '}
                                    <Money cents={settlement.amount_cents} />{' '}
                                    para você
                                </>
                            )}{' '}
                            <span className="text-muted-foreground">
                                em {formatDate(settlement.date)} ·{' '}
                                {settlement.count === 1
                                    ? '1 despesa'
                                    : `${settlement.count} despesas`}
                            </span>
                        </span>
                        {settlement.can_undo && (
                            <ConfirmDialog
                                destructive={false}
                                url={expenses.settlements.destroy.url(
                                    settlement.id,
                                )}
                                title="Desfazer o acerto?"
                                description="As despesas deste acerto voltam a ficar pendentes, menos as que já foram vinculadas a um PIX na caixa de entrada."
                                confirmLabel="Desfazer"
                                trigger={
                                    <Button size="sm" variant="ghost">
                                        <Undo2 />
                                        Desfazer
                                    </Button>
                                }
                            />
                        )}
                    </div>
                ))}

                {balance.earlier.length > 0 && (
                    <p className="border-t pt-3 text-sm text-muted-foreground">
                        Em aberto de outros meses:{' '}
                        {balance.earlier.map((earlier, index) => (
                            <span key={earlier.month}>
                                {index > 0 && ' · '}
                                <Link
                                    href={expenses.index({
                                        query: { month: earlier.month },
                                    })}
                                    className="font-medium text-foreground underline underline-offset-4"
                                >
                                    {formatMonth(earlier.month)}
                                </Link>{' '}
                                {earlier.net_cents === 0
                                    ? '(quites)'
                                    : earlier.net_cents > 0
                                      ? `(você paga ${formatMoney(earlier.net_cents)})`
                                      : `(${partner.first_name} paga ${formatMoney(-earlier.net_cents)})`}
                            </span>
                        ))}
                    </p>
                )}
            </CardContent>
        </Card>
    );
}
