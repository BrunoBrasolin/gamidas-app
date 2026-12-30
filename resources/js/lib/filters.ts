/**
 * The label of the option a filter is set to, or null when it is not in use.
 */
export function optionLabel(
    options: [string, string][],
    value: string | number | null,
): string | null {
    if (value === null) {
        return null;
    }

    return (
        options.find(([option]) => option === String(value))?.[1] ??
        String(value)
    );
}
