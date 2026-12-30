import { ChevronDown } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import { formatMoney } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { BankCatalogAction, BankTransaction } from '@/types';

/**
 * Whether the choice becomes a rule for the counterparty, in one line that
 * says what the rule will do. For which value it counts and whether it
 * catalogues by itself are behind "Ajustar".
 */
export function CatalogRule({
    transaction,
    action,
    remember,
    onRememberChange,
    onlyThisAmount,
    onOnlyThisAmountChange,
    autoApply,
    onAutoApplyChange,
    keptRule,
}: {
    transaction: BankTransaction;
    action: BankCatalogAction;
    remember: boolean;
    onRememberChange: (remember: boolean) => void;
    onlyThisAmount: boolean;
    onOnlyThisAmountChange: (onlyThis: boolean) => void;
    autoApply: boolean;
    onAutoApplyChange: (autoApply: boolean) => void;
    /** The rule that keeps covering the other values, when there is one. */
    keptRule: { label: string; suggests: string } | null;
}) {
    const [adjusting, setAdjusting] = useState(false);
    const amount = formatMoney(transaction.amount_cents);
    const detailsId = `catalog-rule-${transaction.id}`;
    const summary = [
        onlyThisAmount ? `só quando for ${amount}` : 'qualquer valor',
        ...(action === 'link' ? ['só se for recorrente'] : []),
        ...(autoApply ? ['cataloga sozinho'] : []),
    ].join(' · ');

    return (
        <div className="rounded-md border px-3 py-2">
            <div className="flex min-h-8 items-center gap-2">
                <Checkbox
                    id={`catalog-remember-${transaction.id}`}
                    checked={remember}
                    onCheckedChange={(checked) =>
                        onRememberChange(checked === true)
                    }
                />
                <Label
                    htmlFor={`catalog-remember-${transaction.id}`}
                    className="block min-w-0 flex-1 leading-snug font-normal break-words"
                >
                    Lembrar para “{transaction.display_name}”
                    {remember && (
                        <span className="text-muted-foreground">
                            {' '}
                            · {summary}
                        </span>
                    )}
                </Label>
                {remember && (
                    <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        className="-mr-2 shrink-0"
                        aria-expanded={adjusting}
                        aria-controls={detailsId}
                        onClick={() => setAdjusting(!adjusting)}
                    >
                        Ajustar
                        <ChevronDown
                            className={cn(
                                'transition-transform',
                                adjusting && 'rotate-180',
                            )}
                            aria-hidden
                        />
                    </Button>
                )}
            </div>

            {remember && keptRule && (
                <p className="mt-1 pl-6 text-xs text-muted-foreground">
                    A regra “{keptRule.label}” continua sugerindo “
                    {keptRule.suggests}” para os outros valores.
                </p>
            )}

            <div
                id={detailsId}
                hidden={!remember || !adjusting}
                className="mt-2 space-y-3 pb-1 pl-6"
            >
                <div
                    role="radiogroup"
                    aria-label="Valor da regra"
                    className="space-y-1 text-sm"
                >
                    {(
                        [
                            [false, 'Para qualquer valor'],
                            [true, `Só quando o valor for ${amount}`],
                        ] as const
                    ).map(([onlyThis, label]) => (
                        <label
                            key={label}
                            className="flex cursor-pointer items-center gap-2"
                        >
                            <input
                                type="radio"
                                checked={onlyThisAmount === onlyThis}
                                onChange={() =>
                                    onOnlyThisAmountChange(onlyThis)
                                }
                                className="accent-primary"
                            />
                            {label}
                        </label>
                    ))}
                </div>
                <div className="flex items-start gap-2">
                    <Checkbox
                        id={`catalog-auto-${transaction.id}`}
                        checked={autoApply}
                        onCheckedChange={(checked) =>
                            onAutoApplyChange(checked === true)
                        }
                    />
                    <div className="grid gap-0.5">
                        <Label
                            htmlFor={`catalog-auto-${transaction.id}`}
                            className="leading-snug font-normal"
                        >
                            Catalogar sozinho, sem passar pela caixa de entrada
                        </Label>
                        <p className="text-xs text-muted-foreground">
                            As pendentes que batem com a regra também são
                            catalogadas agora.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    );
}
