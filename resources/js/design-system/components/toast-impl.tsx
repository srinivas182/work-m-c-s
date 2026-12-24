import { Toaster as Sonner, toast } from 'sonner';
import type { ResolvedTheme } from '../theme/theme';

/** The toast library itself — loaded on demand through ./toast.tsx; import from there, not here. */
export function Toaster({ theme }: { theme: ResolvedTheme }) {
  return (
    <Sonner
      theme={theme}
      position="bottom-right"
      closeButton
      toastOptions={{
        classNames: {
          toast:
            '!rounded-xl !border !border-border !bg-surface-raised !text-fg !shadow-lg !font-sans',
          description: '!text-fg-muted',
          actionButton: '!bg-primary !text-primary-fg',
          // WCAG 2.2 target size: at least 24×24 px, easy to hit on a phone.
          closeButton: '!size-7 !border-border !bg-surface-raised !text-fg-muted',
        },
      }}
    />
  );
}

export { toast };
