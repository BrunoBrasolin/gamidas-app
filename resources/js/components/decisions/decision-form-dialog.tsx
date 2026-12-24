import { Form } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { useState } from 'react';
import { FormField } from '@/components/finance/form-field';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { MAX_TITLE } from '@/lib/decisions';
import decisions from '@/routes/decisions';

/** Names a new decision or renames an existing one. */
export function DecisionFormDialog({
    decision,
    trigger,
}: {
    decision?: { id: number; title: string };
    trigger: ReactNode;
}) {
    const [open, setOpen] = useState(false);
    const form = decision
        ? decisions.update.form(decision.id)
        : decisions.store.form();

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>{trigger}</DialogTrigger>
            <DialogContent className="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>
                        {decision ? 'Renomear decisão' : 'Nova decisão'}
                    </DialogTitle>
                    <DialogDescription>
                        {decision
                            ? 'Os prós e contras continuam os mesmos.'
                            : 'Dê um nome à decisão. Os prós e contras vêm em seguida.'}
                    </DialogDescription>
                </DialogHeader>
                <Form
                    {...form}
                    options={{ preserveScroll: true }}
                    onSuccess={() => setOpen(false)}
                    className="space-y-4"
                >
                    {({ errors, processing }) => (
                        <>
                            <FormField
                                id="decision-title"
                                label="Nome da decisão"
                                error={errors.title}
                            >
                                <Input
                                    id="decision-title"
                                    name="title"
                                    required
                                    maxLength={MAX_TITLE}
                                    autoFocus
                                    autoComplete="off"
                                    placeholder="Ex.: Trocar de carro este ano?"
                                    defaultValue={decision?.title}
                                />
                            </FormField>
                            <DialogFooter>
                                <Button type="submit" disabled={processing}>
                                    {processing && <Spinner />}
                                    {decision ? 'Salvar' : 'Criar decisão'}
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
