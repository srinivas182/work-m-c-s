import { createInertiaApp, router } from '@inertiajs/react';
import { createRoot, hydrateRoot } from 'react-dom/client';
import type { ComponentType } from 'react';
import { type Currency, setCurrency } from '@/i18n';
import { startNeverSilent } from '@/lib/never-silent';
import { signal, startUx } from '@/lib/ux';
import { reportCrash, watchForErrors } from '@/lib/recent-error';
import { resolvePage } from '@/lib/resolve-page';
import { startLite } from '@/lite';
import { startOffline } from '@/offline';

type PageModule = { default: ComponentType };

const pages = {
  ...import.meta.glob<PageModule>(['./pages/**/*.tsx', '!**/*.test.tsx']),
  ...import.meta.glob<PageModule>([
    '../../modules/*/resources/js/pages/**/*.tsx',
    '!**/*.test.tsx',
  ]), // tests are never shipped
};

void createInertiaApp({
  title: (title) => (title ? `${title} · WURK` : 'WURK'),
  resolve: async (name) => (await resolvePage(name, pages)).default,
  setup({ el, App, props }) {
    watchForErrors(); // for "Contact support" (16.3) and Watchtower (18.0)
    startLite(); // lite mode and the data counter (24.4)
    startOffline(); // saved now, sent later (24.5)
    startNeverSilent(); // 115.3: nothing fails without a word (after the outbox, which may keep it)
    startUx(props.initialPage.props); // 127: speed, saves and crashes from real visits; how long key tasks took
    // Money is written in the business's currency (25.1b): each page carries it.
    const currencyOf = (p: { props: Record<string, unknown> }) =>
      p.props.currency as Currency | null;
    setCurrency(currencyOf(props.initialPage));
    router.on('navigate', (e) => setCurrency(currencyOf(e.detail.page)));
    // A screen that crashes while drawing is reported to Watchtower (18.0).
    // Sprint 113: and says so — React empties the screen after such a crash, which looked like a blank page.
    const onUncaughtError = (error: unknown) => {
      if (error instanceof Error) reportCrash(error.message, error.stack, 'render');
      signal('crash');
      console.error(error);
      showCrashNotice(el);
    };
    // Pages rendered on the server (the marketing site) are hydrated, not re-rendered.
    if (el.dataset.serverRendered === 'true') {
      hydrateRoot(el, <App {...props} />, { onUncaughtError });
    } else {
      createRoot(el, { onUncaughtError }).render(<App {...props} />);
    }
    // The loading screen (app.blade.php) is for the first load only: gone once the app has drawn, so a screen that
    // empties #app for a moment later never shows it again.
    requestAnimationFrame(() => document.querySelector('.wurk-boot')?.remove());
  },
  progress: { color: '#6d4aff' },
});

/** What a crashed screen shows instead of nothing: a way to try again and a way back (texts are fixed, never data). */
function showCrashNotice(el: HTMLElement): void {
  requestAnimationFrame(() => {
    if (el.childElementCount > 0) return; // something is still drawn: leave it
    const box = document.createElement('div');
    box.setAttribute('role', 'alert');
    box.style.cssText =
      'max-width:32rem;margin:15vh auto;padding:0 1.5rem;text-align:center;font-family:system-ui,sans-serif';
    const title = document.createElement('p');
    title.style.cssText = 'font-size:1.125rem;font-weight:600;margin:0 0 .5rem';
    title.textContent = 'This screen couldn’t open.';
    const body = document.createElement('p');
    body.style.cssText = 'margin:0 0 1.25rem;opacity:.75';
    body.textContent = 'WURK has been told. Try again, or go back.';
    const again = document.createElement('a');
    again.href = window.location.href;
    again.textContent = 'Try again';
    again.style.cssText = 'font-weight:600;margin-right:1.25rem';
    const back = document.createElement('a');
    back.href = '/';
    back.textContent = 'Go to the start';
    box.append(title, body, again, back);
    el.append(box);
  });
}
