import { router } from '@inertiajs/react';
import { ArrowLeftRight, Ban, User, X } from 'lucide-react';
import { useState } from 'react';
import { Money } from '@/components/finance/money';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { formatMoney } from '@/lib/format';
import bank from '@/routes/bank';
import type { BankTransaction } from '@/types';

/**
 * Follows the transactions picked in the inbox: ignores them, records them
 * as personal, or cancels them out together once the money in adds up to the
 * money out (one PIX received and the two sent on).
 */
export function SelectionBar({
    selected,
    onClear,
}: {
    selected: BankTransaction[];
    onClear: () => void;
}) {
    const [processing, setProcessing] = useState<
        'offset' | 'personal' | 'ignore' | null
    >(null);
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
    const mixed = received > 0 && sent > 0;
    const ready = sameAccount && mixed && received === sent;
    const one = selected.length === 1;
    const personalLabel = mixed
        ? 'Despesas e receitas'
        : received > 0
          ? one
              ? 'Receita'
              : 'Receitas'
          : one
            ? 'Despesa pessoal'
            : 'Despesas pessoais';

    function submit(kind: 'offset' | 'personal' | 'ignore') {
        const transaction_ids = selected.map((transaction) => transaction.id);

        router.post(
            kind === 'offset'
                ? bank.inbox.offset.url()
                : bank.inbox.catalogSelected.url(),
            kind === 'offset'
                ? { transaction_ids }
                : { transaction_ids, action: kind },
            {
                preserveScroll: true,
                onStart: () => {
                    setProcessing(kind);
                    setError(null);
                },
                onSuccess: onClear,
                onError: (errors) =>
                    setError(
                        Object.values(errors)[0] ??
                            'Não foi possível concluir. Tente de novo.',
                    ),
                onFinish: () => setProcessing(null),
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
                        {one
                            ? '1 selecionada'
                            : `${selected.length} selecionadas`}
                    </strong>
                    {received > 0 && (
                        <>
                            {' '}
                            · entradas <Money cents={received} />
                        </>
                    )}
                    {sent > 0 && (
                        <>
                            {' '}
                            · saídas <Money cents={sent} />
                        </>
                    )}
                </p>
                <p className="text-xs text-muted-foreground">
                    {error ? (
                        <span className="text-red-600 dark:text-red-400">
                            {error}
                        </span>
                    ) : mixed && !sameAccount ? (
                        'Só dá para compensar transações da mesma conta.'
                    ) : ready ? (
                        'Os valores batem: uma anula a outra e nada vira despesa.'
                    ) : received > sent ? (
                        `Para compensar, marque mais ${formatMoney(received - sent)} em saídas.`
                    ) : (
                        `Para compensar, marque mais ${formatMoney(sent - received)} em entradas.`
                    )}
                </p>
            </div>
            <div className="flex flex-wrap justify-end gap-2 sm:shrink-0">
                <Button size="sm" variant="ghost" onClick={onClear}>
                    <X />
                    Limpar
                </Button>
                <Button
                    size="sm"
                    variant="outline"
                    disabled={processing !== null}
                    onClick={() => submit('ignore')}
                >
                    {processing === 'ignore' ? <Spinner /> : <Ban />}
                    Ignorar
                </Button>
                <Button
                    size="sm"
                    variant="outline"
                    disabled={processing !== null}
                    onClick={() => submit('personal')}
                >
                    {processing === 'personal' ? <Spinner /> : <User />}
                    {personalLabel}
                </Button>
                {mixed && (
                    <Button
                        size="sm"
                        disabled={!ready || processing !== null}
                        onClick={() => submit('offset')}
                    >
                        {processing === 'offset' ? (
                            <Spinner />
                        ) : (
                            <ArrowLeftRight />
                        )}
                        Compensar
                    </Button>
                )}
            </div>
        </div>
    );
}
