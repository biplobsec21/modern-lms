import { useFlashToast } from '@/hooks/use-flash-toast';
import { useTooLargeToast } from '@/hooks/use-too-large-toast';
import { useAppearance } from '@/hooks/use-appearance';
import { Toaster as Sonner, type ToasterProps } from 'sonner';

function Toaster({ ...props }: ToasterProps) {
    const { appearance } = useAppearance();

    useFlashToast();
    useTooLargeToast();

    return (
        <Sonner
            theme={appearance}
            className="toaster group"
            position="bottom-right"
            style={
                {
                    '--normal-bg': 'var(--popover)',
                    '--normal-text': 'var(--popover-foreground)',
                    '--normal-border': 'var(--border)',
                    '--border-radius': 'var(--radius)',
                    fontFamily: 'var(--font-sans)',
                } as React.CSSProperties
            }
            toastOptions={{
                classNames: {
                    toast: '!gap-2 !px-3 !py-2.5 !text-sm !shadow-md',
                    description: '!text-muted-foreground',
                },
            }}
            {...props}
        />
    );
}

export { Toaster };
