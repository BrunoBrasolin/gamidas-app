import { Form } from '@inertiajs/react';
import { FormField } from '@/components/finance/form-field';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import expenses from '@/routes/expenses';
import type { Occurrence } from '@/types';

/**
 * Puts a paid expense back to pending, with the reason. Controlled: it opens
 * from the expense's menu.
 */
export function ReopenPaymentDialog({
    occurrence,
    open,
    onOpenChange,
}: {
    occurrence: Occurrence;
    open: boolean;
    onOpenChange: (open: boolean) => void;
}) {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Reabrir pagamento</DialogTitle>
                    <DialogDescription>
                        “{occurrence.title}” voltará a ficar pendente e passará
                        a seguir os salários atuais. A confirmação anterior
                        continua registrada no histórico.
                    </DialogDescription>
                </DialogHeader>
                <Form
                    {...expenses.payment.destroy.form(occurrence.id)}
                    options={{ preserveScroll: true }}
                    onSuccess={() => onOpenChange(false)}
                    className="space-y-4"
                >
                    {({ errors, processing }) => (
                        <>
                            <FormField
                                id={`reopen-reason-${occurrence.id}`}
                                label="Motivo"
                                error={errors.reason}
                            >
                                <Textarea
                                    id={`reopen-reason-${occurrence.id}`}
                                    name="reason"
                                    required
                                    minLength={3}
                                    maxLength={255}
                                    placeholder="Ex.: pagamento estornado pelo banco"
                                />
                            </FormField>
                            <DialogFooter>
                                <Button
                                    type="submit"
                                    variant="destructive"
                                    disabled={processing}
                                >
                                    {processing && <Spinner />}
                                    Reabrir pagamento
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
