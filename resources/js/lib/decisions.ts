import { ThumbsDown, ThumbsUp } from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import type { DecisionSide } from '@/types';

/** Limits enforced by the server (Decision and DecisionItem models). */
export const MAX_TITLE = 120;
export const MAX_COMMENT = 1000;

/** How each side of a decision is named and painted. */
export const SIDES: Record<
    DecisionSide,
    {
        singular: string;
        plural: string;
        icon: LucideIcon;
        header: string;
        dot: string;
        text: string;
    }
> = {
    pro: {
        singular: 'pró',
        plural: 'prós',
        icon: ThumbsUp,
        header: 'from-emerald-600 to-teal-700 shadow-emerald-600/25',
        dot: 'bg-emerald-500 ring-emerald-500/20',
        text: 'text-emerald-700 dark:text-emerald-400',
    },
    con: {
        singular: 'contra',
        plural: 'contras',
        icon: ThumbsDown,
        header: 'from-rose-500 to-rose-700 shadow-rose-600/25',
        dot: 'bg-rose-500 ring-rose-500/20',
        text: 'text-rose-700 dark:text-rose-400',
    },
};

/** "1 pró", "3 contras". */
export function countLabel(side: DecisionSide, count: number): string {
    return `${count} ${count === 1 ? SIDES[side].singular : SIDES[side].plural}`;
}
