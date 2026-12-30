import { router } from '@inertiajs/react';
import { CheckCircle2, PencilLine } from 'lucide-react';
import { useState } from 'react';
import { ExpenseFormDialog } from '@/components/finance/expense-form-dialog';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import expenses from '@/routes/expenses';
import type { Occurrence } from '@/types';

/**
 * What the viewer can do about a pending expense: confirm its payment or
 * fill in this month's amount; nothing when it waits for someone else.
 * Household expenses are confirmed by the member who did not create them
 * ("Pago pelo Bruno" for an expense created by Letícia); the server enforces
 * this, the UI only reflects it.
 */
export function PaymentActions({ occurrence }: { occurrence: Occurrence }) {
    const [processing, setProcessing] = useState(false);

    if (occurrence.awaits_amount) {
        // A month of a variable bill (e.g. electricity): it can only be paid
        // once this month's amount is filled in.
        return occurrence.can.update ? (
            <ExpenseFormDialog
                occurrence={occurrence}
                month={occurrence.billing_month}
                trigger={
                    <Button
                        size="sm"
                        variant="outline"
                        className="border-amber-500/60 text-amber-700 dark:text-amber-400"
                    >
                        <PencilLine />
                        Informar valor
                    </Button>
                }
            />
        ) : null;
    }

    if (!occurrence.payment.can_confirm) {
        return null;
    }

    return (
        <Button
            size="sm"
            variant="outline"
            disabled={processing}
            onClick={() =>
                router.post(
                    expenses.payment.store.url(occurrence.id),
                    {},
                    {
                        preserveScroll: true,
                        onStart: () => setProcessing(true),
                        onFinish: () => setProcessing(false),
                    },
                )
            }
        >
            {processing ? <Spinner /> : <CheckCircle2 />}
            {occurrence.payment.confirm_label}
        </Button>
    );
}
