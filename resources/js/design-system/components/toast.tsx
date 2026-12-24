import { lazy, Suspense } from 'react';
import type { toast as sonnerToast } from 'sonner';
import type { ResolvedTheme } from '../theme/theme';

/**
 * Toasts, loaded only when needed (Dec 2026 housekeeping). The toast library used to ride in every page's first
 * download, but most visits never show a toast. Now the toaster's code loads after the page has drawn, and a
 * `toast()` call made before it arrives simply waits for it — nothing is lost and the call sites don't change.
 *
 * Mount `<Toaster />` once in the app shell. Use `toast()` / `toast.success()` anywhere.
 */
const load = () => import('./toast-impl');

const LazyToaster = lazy(() => load().then((m) => ({ default: m.Toaster })));

export function Toaster({ theme }: { theme: ResolvedTheme }) {
  return (
    <Suspense fallback={null}>
      <LazyToaster theme={theme} />
    </Suspense>
  );
}

type Message = Parameters<typeof sonnerToast>[0];
type Options = Parameters<typeof sonnerToast>[1];
type Kind = 'success' | 'error' | 'warning' | 'info';

const show = (kind: Kind | null, message: Message, options?: Options): void => {
  void load().then(({ toast: t }) => (kind ? t[kind](message, options) : t(message, options)));
};

export const toast = Object.assign(
  (message: Message, options?: Options) => show(null, message, options),
  {
    success: (message: Message, options?: Options) => show('success', message, options),
    error: (message: Message, options?: Options) => show('error', message, options),
    warning: (message: Message, options?: Options) => show('warning', message, options),
    info: (message: Message, options?: Options) => show('info', message, options),
  },
);
