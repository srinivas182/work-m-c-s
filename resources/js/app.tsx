import { createInertiaApp, router } from '@inertiajs/react';
import { createRoot, hydrateRoot } from 'react-dom/client';
import type { ComponentType } from 'react';
import { type Currency, setCurrency } from '@/i18n';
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
    // Money is written in the business's currency (25.1b): each page carries it.
    const currencyOf = (p: { props: Record<string, unknown> }) =>
      p.props.currency as Currency | null;
    setCurrency(currencyOf(props.initialPage));
    router.on('navigate', (e) => setCurrency(currencyOf(e.detail.page)));
    // A screen that crashes while drawing is reported to Watchtower (18.0).
    const onUncaughtError = (error: unknown) => {
      if (error instanceof Error) reportCrash(error.message, error.stack, 'render');
      console.error(error);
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
