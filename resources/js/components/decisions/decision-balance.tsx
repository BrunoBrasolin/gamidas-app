import { countLabel, SIDES } from '@/lib/decisions';
import { cn } from '@/lib/utils';

/** A bar split between the pros and the cons, by how many there are. */
export function DecisionBalance({
    pros,
    cons,
    className,
}: {
    pros: number;
    cons: number;
    className?: string;
}) {
    return (
        <div className={cn('space-y-1.5', className)}>
            <div
                className="flex h-1.5 gap-0.5 overflow-hidden rounded-full bg-muted"
                aria-hidden
            >
                <span
                    className="basis-0 bg-emerald-500 transition-[flex-grow] duration-500"
                    style={{ flexGrow: pros }}
                />
                <span
                    className="basis-0 bg-rose-500 transition-[flex-grow] duration-500"
                    style={{ flexGrow: cons }}
                />
            </div>
            <div className="flex justify-between gap-2 text-xs font-medium tabular-nums">
                <span className={SIDES.pro.text}>
                    {countLabel('pro', pros)}
                </span>
                <span className={SIDES.con.text}>
                    {countLabel('con', cons)}
                </span>
            </div>
        </div>
    );
}
