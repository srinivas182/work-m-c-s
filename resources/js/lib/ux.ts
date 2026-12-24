import { router } from '@inertiajs/react';

/**
 * Sprint 127 — signals from real visits, first-party and tiny (no outside script):
 * - load: how fast the first page of a visit showed (largest contentful paint);
 * - nav:  how fast moving to the next page was;
 * - tap:  the slowest answer to a tap on each page (interaction delay);
 * - save_ok / save_bad: a save that worked, or came back with problems to fix;
 * - crash / offline: a screen that couldn't open, a lost connection.
 * Sent in small batches with the page's ids taken out; nothing about the person. Also sends how long a key task took,
 * so "Was that easy?" has the time next to the answer.
 */
interface UxProps {
  task?: { id: string; task: string; label: string; ask: boolean } | null;
  rate_url?: string;
  signals_url?: string;
}
interface Signal {
  kind: string;
  page: string;
  value?: number;
  device: 'phone' | 'desktop';
}

let props: UxProps | null = null;
let queue: Signal[] = [];
let enteredAt = performance.now();
let taskSeconds: number | null = null;
let slowestTap = 0;
let navStart: number | null = null;
let saving: string | null = null;
const sentTasks = new Set<string>();

const device = (): 'phone' | 'desktop' =>
  window.matchMedia('(max-width: 767px)').matches ? 'phone' : 'desktop';

/** The page without the business's handle: /glow/contacts → /contacts (the server also strips ids). */
function page(): string {
  const path = window.location.pathname;
  const handle = props?.signals_url?.match(/^\/([^/]+)\/ux\//)?.[1];
  return handle && path.startsWith(`/${handle}`) ? path.slice(handle.length + 1) || '/' : path;
}

function xsrf(): string {
  const m = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);
  return m?.[1] ? decodeURIComponent(m[1]) : '';
}

function post(url: string, body: unknown): void {
  try {
    void fetch(url, {
      method: 'POST',
      keepalive: true,
      credentials: 'same-origin',
      headers: {
        'Content-Type': 'application/json',
        Accept: 'application/json',
        'X-XSRF-TOKEN': xsrf(),
      },
      body: JSON.stringify(body),
    }).catch(() => undefined);
  } catch {
    // Measuring must never get in the way.
  }
}

export function signal(kind: string, value?: number): void {
  if (!props?.signals_url) return;
  queue.push({
    kind,
    page: page(),
    value: value === undefined ? undefined : Math.round(value),
    device: device(),
  });
  if (queue.length >= 20) flush();
}

function flush(): void {
  if (slowestTap > 0) {
    signal('tap', slowestTap);
    slowestTap = 0;
  }
  if (!props?.signals_url || queue.length === 0) return;
  post(props.signals_url, { signals: queue.slice(0, 40) });
  queue = [];
}

/** Send a key task's time once it's done; "Was that easy?" itself is answered in TaskRating. */
export function rateTask(
  id: string,
  data: { score?: number; comment?: string; seconds?: number },
): void {
  if (props?.rate_url) post(props.rate_url, { id, ...data });
}

export function startUx(initial: Record<string, unknown>): void {
  if (typeof window === 'undefined' || typeof PerformanceObserver === 'undefined') return;
  props = (initial.ux ?? null) as UxProps | null;

  /** A key task just saved: its page carries the task, and we know how long the person was on the page before saving. */
  const sendTaskTime = (page: { props: Record<string, unknown> }) => {
    props = ((page.props as { ux?: UxProps | null }).ux ?? null) as UxProps | null;
    const task = props?.task;
    if (task && !sentTasks.has(task.id)) {
      sentTasks.add(task.id);
      rateTask(task.id, taskSeconds === null ? {} : { seconds: Math.round(taskSeconds) });
    }
  };
  router.on('navigate', (e) => {
    flush();
    sendTaskTime(e.detail.page);
    enteredAt = performance.now();
    taskSeconds = null;
  });
  router.on('start', (e) => {
    const method = String(e.detail.visit.method).toLowerCase();
    if (method === 'get') navStart = performance.now();
    else {
      saving = method;
      // How long the person was on this page before saving: the time the task took.
      taskSeconds = (performance.now() - enteredAt) / 1000;
    }
  });
  router.on('error', () => {
    if (saving) signal('save_bad');
    saving = null;
  });
  router.on('success', (e) => {
    if (saving) {
      signal('save_ok');
      sendTaskTime(e.detail.page);
      enteredAt = performance.now();
    }
    saving = null;
  });
  router.on('finish', () => {
    if (navStart !== null) signal('nav', performance.now() - navStart);
    navStart = null;
  });

  try {
    let lcp = 0;
    new PerformanceObserver((list) => {
      for (const entry of list.getEntries()) lcp = Math.max(lcp, entry.startTime);
    }).observe({ type: 'largest-contentful-paint', buffered: true });
    const sendLoad = () => {
      if (lcp > 0) signal('load', lcp);
      lcp = 0;
    };
    addEventListener('pointerdown', sendLoad, { once: true, capture: true });
    setTimeout(sendLoad, 8000);
  } catch {
    // Not every browser measures this.
  }
  try {
    new PerformanceObserver((list) => {
      for (const entry of list.getEntries()) slowestTap = Math.max(slowestTap, entry.duration);
    }).observe({ type: 'event', buffered: true, durationThreshold: 40 } as PerformanceObserverInit);
  } catch {
    // Not every browser measures this.
  }

  addEventListener('offline', () => signal('offline'));
  addEventListener('pagehide', flush);
  document.addEventListener('visibilitychange', () => {
    if (document.visibilityState === 'hidden') flush();
  });
  setInterval(flush, 20_000);
}
