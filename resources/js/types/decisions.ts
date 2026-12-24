export type DecisionSide = 'pro' | 'con';

/** One pro or con of a decision. */
export type DecisionItem = {
    id: number;
    side: DecisionSide;
    title: string;
    comment: string | null;
    /** First name of who added it. */
    created_by: string | null;
};

export type Decision = {
    id: number;
    title: string;
    created_by: string | null;
    created_at: string | null;
    items: DecisionItem[];
};

/** A decision as shown in the list. */
export type DecisionSummary = {
    id: number;
    title: string;
    created_by: string | null;
    updated_at: string | null;
    pros_count: number;
    cons_count: number;
};
