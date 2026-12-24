import { Form, router } from '@inertiajs/react';
import { Trash2 } from 'lucide-react';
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
import { Textarea } from '@/components/ui/textarea';
import { ToggleGroup, ToggleGroupItem } from '@/components/ui/toggle-group';
import { MAX_COMMENT, MAX_TITLE, SIDES } from '@/lib/decisions';
import { capitalize } from '@/lib/format';
import decisions from '@/routes/decisions';
import type { DecisionItem, DecisionSide } from '@/types';

/** Edits a pro or con, moves it to the other side or removes it. */
export function DecisionItemDialog({
    decisionId,
    item,
    trigger,
}: {
    decisionId: number;
    item: DecisionItem;
    trigger: ReactNode;
}) {
    const [open, setOpen] = useState(false);

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>{trigger}</DialogTrigger>
            <DialogContent className="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>
                        Editar {SIDES[item.side].singular}
                    </DialogTitle>
                    <DialogDescription>
                        {item.created_by
                            ? `Adicionado por ${item.created_by}.`
                            : 'Altere o título, o comentário ou o lado.'}
                    </DialogDescription>
                </DialogHeader>
                {/* Mounted only while open, so it always starts from the saved item. */}
                <ItemForm
                    decisionId={decisionId}
                    item={item}
                    onDone={() => setOpen(false)}
                />
            </DialogContent>
        </Dialog>
    );
}

function ItemForm({
    decisionId,
    item,
    onDone,
}: {
    decisionId: number;
    item: DecisionItem;
    onDone: () => void;
}) {
    const [side, setSide] = useState<DecisionSide>(item.side);
    const [removing, setRemoving] = useState(false);
    const target = { decision: decisionId, item: item.id };

    function remove() {
        router.delete(decisions.items.destroy.url(target), {
            preserveScroll: true,
            onStart: () => setRemoving(true),
            onSuccess: onDone,
            onFinish: () => setRemoving(false),
        });
    }

    return (
        <Form
            {...decisions.items.update.form(target)}
            options={{ preserveScroll: true }}
            onSuccess={onDone}
            className="space-y-4"
        >
            {({ errors, processing }) => (
                <>
                    <input type="hidden" name="side" value={side} />
                    <ToggleGroup
                        type="single"
                        variant="outline"
                        value={side}
                        onValueChange={(value) => {
                            if (value) {
                                setSide(value as DecisionSide);
                            }
                        }}
                        aria-label="Lado"
                        className="w-full"
                    >
                        {(['pro', 'con'] as const).map((value) => {
                            const Icon = SIDES[value].icon;

                            return (
                                <ToggleGroupItem key={value} value={value}>
                                    <Icon
                                        className={SIDES[value].text}
                                        aria-hidden
                                    />
                                    {capitalize(SIDES[value].singular)}
                                </ToggleGroupItem>
                            );
                        })}
                    </ToggleGroup>
                    <FormField
                        id="item-title"
                        label="Título"
                        error={errors.title ?? errors.side}
                    >
                        <Input
                            id="item-title"
                            name="title"
                            required
                            maxLength={MAX_TITLE}
                            autoComplete="off"
                            defaultValue={item.title}
                        />
                    </FormField>
                    <FormField
                        id="item-comment"
                        label="Comentário (opcional)"
                        error={errors.comment}
                    >
                        <Textarea
                            id="item-comment"
                            name="comment"
                            maxLength={MAX_COMMENT}
                            className="max-h-60"
                            defaultValue={item.comment ?? ''}
                        />
                    </FormField>
                    <DialogFooter className="sm:justify-between">
                        <Button
                            type="button"
                            variant="ghost"
                            disabled={processing || removing}
                            onClick={remove}
                        >
                            {removing ? <Spinner /> : <Trash2 />}
                            Excluir
                        </Button>
                        <Button type="submit" disabled={processing || removing}>
                            {processing && <Spinner />}
                            Salvar
                        </Button>
                    </DialogFooter>
                </>
            )}
        </Form>
    );
}
