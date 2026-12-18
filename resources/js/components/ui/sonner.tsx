import { useFlashToast } from '@/hooks/use-flash-toast';
import { useGlobalFeedback } from '@/hooks/use-global-feedback';
import { useAppearance } from '@/hooks/use-appearance';
import { Toaster as Sonner, type ToasterProps } from 'sonner';

function Toaster({ ...props }: ToasterProps) {
    const { appearance, resolvedAppearance } = useAppearance();

    useFlashToast();
    useGlobalFeedback();

    return (
        <Sonner
            theme={appearance === 'system' ? 'system' : resolvedAppearance}
            className="toaster group"
            position="bottom-right"
            style={
                {
                    '--normal-bg': 'var(--popover)',
                    '--normal-text': 'var(--popover-foreground)',
                    '--normal-border': 'var(--border)',
                } as React.CSSProperties
            }
            {...props}
        />
    );
}

export { Toaster };
