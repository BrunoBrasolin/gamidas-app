import type { KeyboardEvent, MouseEvent, PointerEvent } from 'react';
import { useEffect, useRef, useState } from 'react';

/** How far the mouse goes before a click becomes a drag. */
const THRESHOLD = 6;
/** Dragging this close to the top or bottom of the window scrolls the page. */
const EDGE = 70;

function movedTo(ids: number[], id: number, target: number): number[] {
    const next = ids.filter((other) => other !== id);
    next.splice(ids.indexOf(target), 0, id);

    return next;
}

/**
 * Reorders a list by dragging, with pointer events so it also works on touch
 * screens. The mouse drags an item from anywhere; touch only from its handle,
 * so the page still scrolls. The arrow keys move the focused handle's item.
 */
export function useDragOrder(ids: number[], onChange: (ids: number[]) => void) {
    const [preview, setPreview] = useState<number[] | null>(null);
    const [dragging, setDragging] = useState<number | null>(null);
    const dragged = useRef(false);
    const stop = useRef<(() => void) | null>(null);

    useEffect(() => () => stop.current?.(), []);

    function start(event: PointerEvent<HTMLElement>, id: number) {
        // React also bubbles events here from dialogs opened by the item.
        if (!event.currentTarget.contains(event.target as Node)) {
            return;
        }

        dragged.current = false;

        const onHandle = (event.target as Element).closest(
            '[data-drag-handle]',
        );

        if (
            event.button !== 0 ||
            stop.current ||
            (event.pointerType !== 'mouse' && !onHandle)
        ) {
            return;
        }

        const { clientX, clientY, pointerId } = event;
        let order = ids;
        let over: number | null = null;

        function move(next: globalThis.PointerEvent) {
            if (next.pointerId !== pointerId) {
                return;
            }

            if (!dragged.current) {
                if (
                    Math.hypot(next.clientX - clientX, next.clientY - clientY) <
                    THRESHOLD
                ) {
                    return;
                }

                dragged.current = true;
                setDragging(id);
            }

            if (next.clientY < EDGE) {
                window.scrollBy(0, -12);
            } else if (next.clientY > window.innerHeight - EDGE) {
                window.scrollBy(0, 12);
            }

            const item = document
                .elementFromPoint(next.clientX, next.clientY)
                ?.closest<HTMLElement>('[data-drag-id]');
            const target = item ? Number(item.dataset.dragId) : null;

            // An item that slid under the pointer only counts again after the
            // pointer leaves it; otherwise the two would keep swapping.
            if (target === over) {
                return;
            }

            over = target;

            if (target !== null && target !== id && order.includes(target)) {
                order = movedTo(order, id, target);
                setPreview(order);
            }
        }

        function finish(save: boolean) {
            stop.current?.();
            setDragging(null);
            setPreview(null);

            if (save && order.join() !== ids.join()) {
                onChange(order);
            }
        }

        function up(next: globalThis.PointerEvent) {
            if (next.pointerId === pointerId) {
                finish(next.type === 'pointerup');
            }
        }

        function key(next: globalThis.KeyboardEvent) {
            if (next.key === 'Escape') {
                finish(false);
            }
        }

        window.addEventListener('pointermove', move);
        window.addEventListener('pointerup', up);
        window.addEventListener('pointercancel', up);
        window.addEventListener('keydown', key);
        stop.current = () => {
            window.removeEventListener('pointermove', move);
            window.removeEventListener('pointerup', up);
            window.removeEventListener('pointercancel', up);
            window.removeEventListener('keydown', key);
            stop.current = null;
        };
    }

    return {
        order: preview ?? ids,
        dragging,
        itemProps: (id: number) => ({
            'data-drag-id': id,
            onPointerDown: (event: PointerEvent<HTMLElement>) =>
                start(event, id),
            // The click that ends a drag must not open the item.
            onClickCapture: (event: MouseEvent) => {
                if (dragged.current) {
                    dragged.current = false;
                    event.preventDefault();
                    event.stopPropagation();
                }
            },
        }),
        handleProps: (id: number) => ({
            'data-drag-handle': true,
            onKeyDown: (event: KeyboardEvent) => {
                const delta =
                    event.key === 'ArrowUp' || event.key === 'ArrowLeft'
                        ? -1
                        : event.key === 'ArrowDown' ||
                            event.key === 'ArrowRight'
                          ? 1
                          : 0;
                const target = ids[ids.indexOf(id) + delta];

                if (delta !== 0) {
                    event.preventDefault();

                    if (target !== undefined) {
                        onChange(movedTo(ids, id, target));
                    }
                }
            },
        }),
    };
}
