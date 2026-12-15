import { router } from '@inertiajs/react';
import { toast } from '@/design-system/components/toast';
import { __ } from '@/i18n';

/**
 * Sprint 115.3: nothing an owner does may fail without a word. Three gaps closed here:
 * - a problem the form doesn't show next to a field (an error for a field the screen doesn't have) — said in a toast;
 * - an answer that isn't a WURK page (a file too big for the server, a busy server) — said in plain words instead of
 *   Inertia's raw error box;
 * - a dropped connection on a screen that can't save for later — said, so the owner knows to try again.
 */
export function messageFor(status: number): string {
  if (status === 413)
    return __('That file is too big to upload. Try a smaller photo or file (under 20 MB).');
  if (status === 429)
    return __('That was a lot of attempts in a short time. Please wait a minute and try again.');
  if (status === 419) return __('This page timed out. Please try again.');
  if (status === 401) return __('You were signed out. Please sign in again.');
  if (status === 403 || status === 404) return __('That isn’t available to you here.');
  if (status >= 500)
    return __(
      'That didn’t go through — something went wrong on our side. Please try again in a moment.',
    );
  return __('That didn’t go through. Please check it and try again.');
}

/** The messages a person can't already see on the screen (a field error shown next to its field is enough). */
export function unseen(errors: Record<string, string>, onScreen: string): string[] {
  const seen = onScreen.replace(/\s+/g, ' ');
  return [...new Set(Object.values(errors))].filter(
    (m) => m !== '' && !seen.includes(m.replace(/\s+/g, ' ')),
  );
}

export function startNeverSilent(): void {
  router.on('error', (e) => {
    const errors = e.detail.errors as Record<string, string>;
    // After the screen has drawn the errors it does show.
    window.setTimeout(() => {
      const left = unseen(errors, document.body.innerText);
      if (left.length > 0)
        toast.error(__('That didn’t save'), { description: left.slice(0, 3).join(' ') });
    }, 150);
  });
  router.on('httpException', (e) => {
    toast.error(messageFor(e.detail.response.status));
    return false; // no raw error box
  });
  router.on('networkError', (e) => {
    // The offline outbox (24.5, registered first) keeps what it can and shows it; everything else is said here.
    if (e.defaultPrevented) return;
    toast.error(__('No connection — that didn’t go through. Check your signal and try again.'));
  });
}
