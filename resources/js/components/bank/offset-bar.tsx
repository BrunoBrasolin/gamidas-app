import { router } from '@inertiajs/react';
import { ArrowLeftRight, X } from 'lucide-react';
import { useState } from 'react';
import { Money } from '@/components/finance/money';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { formatMoney } from '@/lib/format';
import bank from '@/routes/bank';
import type { BankTransaction } from '@/types';

/**
 * Follows the transactions picked in the inbox and cancels them out together
 * once the money in adds up to the money out (one PIX received and the two
 * sent on).
 */
export function OffsetBar({
    selected,
    onClear,
}: {
    selected: BankTransaction[];
    onClear: () => void;
}) {
    const [processing, setProcessing] = useState(false);
    const [error, setError] = useState<string | null>(null);

    if (selected.length === 0) {
        return null;
    }

    const total = (direction: 'in' | 'out') =>
        selected
            .filter((transaction) => transaction.direction === direction)
            .reduce((sum, transaction) => sum + transaction.amount_cents, 0);
    const received = total('in');
    const sent = total('out');
    const sameAccount =
        new Set(selected.map((transaction) => transaction.account.id)).size ===
        1;
    const ready = sameAccount && received > 0 && received === sent;

    function submit() {
        router.post(
            bank.inbox.offset.url(),
            { transaction_ids: selected.map((transaction) => transaction.id) },
            {
                preserveScroll: true,
                onStart: () => {
                    setProcessing(true);
                    setError(null);
                },
                onSuccess: onClear,
                onError: (errors) =>
                    setError(
                        Object.values(errors)[0] ??
                            'Não foi possível compensar.',
                    ),
                onFinish: () => setProcessing(false),
            },
        );
    }

    return (
        <div
            role="region"
            aria-label="Transações selecionadas"
            className="sticky bottom-4 z-10 flex flex-col gap-3 rounded-lg border bg-background p-3 shadow-lg sm:flex-row sm:items-center sm:justify-between"
        >
            <div className="text-sm" aria-live="polite">
                <p>
                    <strong>
                        {selected.length === 1
                            ? '1 selecionada'
                            : `${selected.length} selecionadas`}
                    </strong>{' '}
                    · entradas <Money cents={received} /> · saídas{' '}
                    <Money cents={sent} />
                </p>
                <p className="text-xs text-muted-foreground">
                    {error ? (
                        <span className="text-red-600 dark:text-red-400">
                            {error}
                        </span>
                    ) : !sameAccount ? (
                        'Só dá para compensar transações da mesma conta.'
                    ) : ready ? (
                        'Os valores batem: uma anula a outra e nada vira despesa.'
                    ) : received > sent ? (
                        `Marque mais ${formatMoney(received - sent)} em saídas para compensar.`
                    ) : (
                        `Marque mais ${formatMoney(sent - received)} em entradas para compensar.`
                    )}
                </p>
            </div>
            <div className="flex justify-end gap-2">
                <Button size="sm" variant="ghost" onClick={onClear}>
                    <X />
                    Limpar
                </Button>
                <Button
                    size="sm"
                    disabled={!ready || processing}
                    onClick={submit}
                >
                    {processing ? <Spinner /> : <ArrowLeftRight />}
                    Compensar
                </Button>
            </div>
        </div>
    );
}
