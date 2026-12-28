import { dockAfterFirstScreen } from './site-dock';
/**
 * Islands for published websites: the few interactive parts, enhancing static HTML that
 * already works without JavaScript (the slideshow swipes, before & after shows a 50/50 split).
 * Mirrors the React behaviour of BeforeAfter, HeroSlideshow and PromotionBanner.
 */
import { money } from '@/i18n';
import {
  BILL_MAX as SAVINGS_MAX,
  estimate as savingsEstimate,
  quoteHref,
  rands,
} from '@modules/Website/resources/js/site/savings';
import {
  estimateHref,
  estimateRange,
  estimateSummary,
  type EstimateItem,
} from '@modules/Website/resources/js/site/estimate';

const ACTIVE = ['w-5', 'bg-[var(--s-brand)]'];
const INACTIVE = ['w-1.5', 'bg-[var(--s-border)]'];

function beforeAfter(root: HTMLElement): void {
  const range = root.querySelector<HTMLInputElement>('[data-ba-range]');
  const clip = root.querySelector<HTMLElement>('[data-ba-clip]');
  const line = root.querySelector<HTMLElement>('[data-ba-line]');
  range?.addEventListener('input', () => {
    const split = Number(range.value);
    if (clip) clip.style.clipPath = `inset(0 ${100 - split}% 0 0)`;
    if (line) line.style.left = `${split}%`;
  });
}

function slideshow(root: HTMLElement): void {
  const track = root.querySelector<HTMLElement>('[data-hs-track]');
  const dots = [...root.querySelectorAll<HTMLButtonElement>('[data-hs-dot]')];
  const pause = root.querySelector<HTMLButtonElement>('[data-hs-pause]');
  if (!track || dots.length < 2) return;
  const count = dots.length;
  let index = 0;
  let paused = false;
  let held = false;
  const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const autoplay = root.dataset.autoplay === '1' && !reduced;
  // The server renders it hidden (it can't know the visitor's preference): show it when the slideshow moves.
  if (pause) pause.hidden = reduced;

  const mark = (i: number) => {
    index = i;
    dots.forEach((d, j) => {
      d.setAttribute('aria-current', String(j === i));
      const bar = d.querySelector('[data-hs-bar]');
      bar?.classList.remove(...(j === i ? INACTIVE : ACTIVE));
      bar?.classList.add(...(j === i ? ACTIVE : INACTIVE));
    });
  };
  const go = (to: number) => {
    const next = (to + count) % count;
    const slide = track.children[next] as HTMLElement | undefined;
    track.scrollTo({ left: slide?.offsetLeft ?? 0, behavior: reduced ? 'auto' : 'smooth' });
    mark(next);
  };
  const setPaused = (value: boolean) => {
    paused = value;
    if (!pause) return;
    pause.setAttribute('aria-label', paused ? 'Play slideshow' : 'Pause slideshow');
    pause.querySelector('[data-hs-icon="pause"]')?.classList.toggle('hidden', paused);
    pause.querySelector('[data-hs-icon="play"]')?.classList.toggle('hidden', !paused);
  };

  dots.forEach((d, i) => d.addEventListener('click', () => go(i)));
  root.querySelector('[data-hs-prev]')?.addEventListener('click', () => go(index - 1));
  root.querySelector('[data-hs-next]')?.addEventListener('click', () => go(index + 1));
  pause?.addEventListener('click', () => setPaused(!paused));
  track.addEventListener(
    'scroll',
    () => mark(Math.round(track.scrollLeft / Math.max(1, track.clientWidth))),
    { passive: true },
  );
  for (const [type, value] of [
    ['mouseenter', true],
    ['mouseleave', false],
    ['focusin', true],
    ['focusout', false],
  ] as const) {
    root.addEventListener(type, () => (held = value));
  }
  if (autoplay) {
    window.setInterval(() => {
      if (!paused && !held) go(index + 1);
    }, 7000);
  }
}

function promotion(root: HTMLElement): void {
  root.querySelector('[data-promo-close]')?.addEventListener('click', () => root.remove());
}

/* Booking: service → team member → day → free time → details → confirmation. Elements are built
   with DOM methods only (never HTML strings), so names from the business can't inject markup. */
type BookService = {
  id: string;
  name: string;
  duration: number;
  price_cents: number;
  location?: 'in_person' | 'online' | 'either';
  members: { id: string; name: string; registration?: string | null }[];
  /** Where it's offered, and its price there (several branches only). */
  at?: { branch: string; price_cents: number }[];
};
type BookBranch = { id: string; name: string; address: string | null };
/** A health practice: fixed, versioned consent wording for online consultations. */
type HealthTerms = { consent: string; version: string } | null;

/**
 * A group of choice buttons (free times, classes) is one Tab stop; the arrow keys, Home and End move between the
 * choices (Sprint 18.5b). Thirty times for a day used to be thirty Tab presses before "Your name".
 */
function roving(group: HTMLElement) {
  const buttons = () =>
    Array.from(group.querySelectorAll<HTMLButtonElement>('button:not([disabled])'));
  const sync = () => {
    const all = buttons();
    const current = all.find((b) => b.getAttribute('aria-pressed') === 'true') ?? all[0];
    for (const b of all) b.tabIndex = b === current ? 0 : -1;
  };
  new MutationObserver(sync).observe(group, {
    childList: true,
    subtree: true,
    attributes: true,
    attributeFilter: ['aria-pressed'],
  });
  group.addEventListener('keydown', (e) => {
    const all = buttons();
    const i = all.indexOf(document.activeElement as HTMLButtonElement);
    if (i < 0) return;
    const next =
      e.key === 'ArrowRight' || e.key === 'ArrowDown'
        ? all[(i + 1) % all.length]
        : e.key === 'ArrowLeft' || e.key === 'ArrowUp'
          ? all[(i - 1 + all.length) % all.length]
          : e.key === 'Home'
            ? all[0]
            : e.key === 'End'
              ? all[all.length - 1]
              : undefined;
    if (!next) return;
    e.preventDefault();
    for (const b of all) b.tabIndex = b === next ? 0 : -1;
    next.focus();
  });
  group.setAttribute('aria-description', 'Use the arrow keys to move between the choices.');
  sync();
}

function el<K extends keyof HTMLElementTagNameMap>(
  tag: K,
  props: Partial<HTMLElementTagNameMap[K]> & { class?: string } = {},
  ...children: (Node | string)[]
): HTMLElementTagNameMap[K] {
  const node = document.createElement(tag);
  const { class: cls, ...rest } = props;
  if (cls) node.className = cls;
  Object.assign(node, rest);
  node.append(...children);
  return node;
}
const field =
  'mt-1 w-full rounded-[var(--s-radius)] border border-[var(--s-border)] bg-[var(--s-bg)] px-4 py-3 text-base';
const button =
  'rounded-[var(--s-radius)] bg-[var(--s-brand)] px-5 py-3 font-semibold text-[var(--s-on-brand)] disabled:opacity-60';

async function booking(root: HTMLElement): Promise<void> {
  if (root.dataset.mode === 'tables') return tables(root);
  if (root.dataset.mode === 'classes') return classes(root);
  const api = root.dataset.api ?? '/book';
  let services: BookService[] = [];
  let health: HealthTerms = null;
  let branches: BookBranch[] = [];
  // 129: no times to book (or booking can't load) — show "Ask for a time", so the visitor is never stuck.
  const askInstead = () =>
    root.querySelector<HTMLElement>('[data-booking-ask]')?.removeAttribute('hidden');
  try {
    const r = await fetch(`${api}/services`, { headers: { Accept: 'application/json' } });
    if (!r.ok) return askInstead(); // not available: keep the "call or message us" fallback
    const body = (await r.json()) as {
      services: BookService[];
      health?: HealthTerms;
      branches?: BookBranch[];
    };
    services = body.services;
    branches = body.branches ?? [];
    health = body.health ?? null;
  } catch {
    return askInstead();
  }
  if (services.length === 0) return askInstead();

  const status = el('p', { class: 'text-sm text-[var(--s-fg-muted)]' });
  status.setAttribute('role', 'status');
  const uid = Math.random().toString(36).slice(2, 8);
  const labelled = (text: string, control: HTMLElement) => {
    control.id = `${uid}-${text.replace(/\W+/g, '-').toLowerCase()}`;
    return el('div', {}, el('label', { htmlFor: control.id, class: 'font-medium' }, text), control);
  };
  // With several branches, customers choose one first; services and prices are for that branch.
  const branchSelect = el('select', { class: field });
  for (const b of branches)
    branchSelect.append(
      el('option', { value: b.id }, b.address ? `${b.name} — ${b.address}` : b.name),
    );
  const serviceSelect = el('select', { class: field });
  const fillServices = () => {
    const keep = serviceSelect.value;
    serviceSelect.replaceChildren();
    for (const s of services) {
      const here = branches.length ? s.at?.find((a) => a.branch === branchSelect.value) : undefined;
      if (branches.length && !here) continue; // not offered at this branch
      const price = here?.price_cents ?? s.price_cents;
      serviceSelect.append(
        el(
          'option',
          { value: s.id },
          `${s.name} (${s.duration} min${price ? `, R${(price / 100).toFixed(price % 100 ? 2 : 0)}` : ''})`,
        ),
      );
    }
    if ([...serviceSelect.options].some((o) => o.value === keep)) serviceSelect.value = keep;
  };
  fillServices();
  // Sprint 133b: a service's “Book” link (?service=Knotless%20braids) opens the booking with that service chosen.
  const wanted = (new URLSearchParams(location.search).get('service') ?? '').trim().toLowerCase();
  const match = wanted ? services.find((s) => s.name.trim().toLowerCase() === wanted) : undefined;
  if (match && [...serviceSelect.options].some((o) => o.value === match.id))
    serviceSelect.value = match.id;
  const bookWallet = walletOption(
    `${api.replace(/\W/g, '')}-use-wallet`,
    (c) => `Use up to ${randOf(c)} from your wallet`,
  );
  const priceNow = () => {
    const s = services.find((x) => x.id === serviceSelect.value);
    const here = branches.length ? s?.at?.find((a) => a.branch === branchSelect.value) : undefined;
    return here?.price_cents ?? s?.price_cents ?? 0;
  };
  bookWallet.update(priceNow());
  const bookCoupon = couponField(
    `${api.replace(/\W/g, '')}-coupon`,
    'Coupon code (for bookings with a deposit)',
  );
  const memberSelect = el('select', { class: field });
  const today = new Date();
  const iso = (d: Date) =>
    `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
  const dateInput = el('input', {
    type: 'date',
    class: field,
    value: iso(today),
    min: iso(today),
    max: iso(new Date(today.getTime() + 60 * 864e5)),
  });
  const times = el('div', { class: 'mt-2 flex flex-wrap gap-2' });
  times.setAttribute('role', 'group');
  times.setAttribute('aria-label', 'Free times');
  roving(times);
  let chosen: string | null = null;

  // Where: a choice when the service allows either; a note when it's online only.
  const where = el('fieldset', { class: 'grid gap-1' });
  const whereOnline = el('input', { type: 'radio', name: 'where' });
  const whereInPerson = el('input', { type: 'radio', name: 'where', checked: true });
  whereOnline.id = `${uid}-where-online`;
  whereInPerson.id = `${uid}-where-in-person`;
  where.append(
    el('legend', { class: 'font-medium' }, 'Where'),
    el(
      'div',
      { class: 'flex items-center gap-2' },
      whereInPerson,
      el('label', { htmlFor: whereInPerson.id }, 'In person'),
    ),
    el(
      'div',
      { class: 'flex items-center gap-2' },
      whereOnline,
      el('label', { htmlFor: whereOnline.id }, 'Online (video call)'),
    ),
  );
  const onlineNote = el(
    'p',
    { class: 'text-sm' },
    'This is an online appointment — you’ll get a private joining link.',
  );
  const refreshWhere = () => {
    const location = services.find((s) => s.id === serviceSelect.value)?.location ?? 'in_person';
    where.hidden = location !== 'either';
    onlineNote.hidden = location !== 'online';
  };
  const healthConsent = el('input', { type: 'checkbox' });
  healthConsent.id = `${uid}-health-consent`;
  const healthBox = el(
    'div',
    {
      class: 'flex items-start gap-2 rounded-[var(--s-radius)] border border-[var(--s-border)] p-3',
    },
    healthConsent,
    el('label', { htmlFor: healthConsent.id }, health?.consent ?? ''),
  );
  const refreshHealth = () => {
    const needed = health !== null && isOnline();
    healthBox.hidden = !needed;
    healthConsent.required = needed;
  };
  const isOnline = () => {
    const location = services.find((s) => s.id === serviceSelect.value)?.location ?? 'in_person';
    return location === 'online' || (location === 'either' && whereOnline.checked);
  };
  const refreshMembers = () => {
    const service = services.find((s) => s.id === serviceSelect.value);
    const members = service?.members ?? [];
    // Sprint 109: with only one person offering the service, they're chosen already ("Anyone" would mean them anyway).
    memberSelect.replaceChildren(
      ...(members.length === 1 ? [] : [el('option', { value: '' }, 'Anyone')]),
      ...members.map((m) =>
        el('option', { value: m.id }, m.registration ? `${m.name} — ${m.registration}` : m.name),
      ),
    );
    const only = members.length === 1 ? members[0] : undefined;
    if (only) memberSelect.value = only.id;
  };
  const refreshTimes = async () => {
    chosen = null;
    times.replaceChildren();
    status.textContent = 'Finding free times…';
    const q = new URLSearchParams({ service: serviceSelect.value, date: dateInput.value });
    if (memberSelect.value) q.set('member', memberSelect.value);
    if (branches.length) q.set('branch', branchSelect.value);
    const r = await fetch(`${api}/times?${q}`, { headers: { Accept: 'application/json' } }).catch(
      () => null,
    );
    const list = r?.ok
      ? ((await r.json()) as { times: { starts_at: string; label: string }[] }).times
      : [];
    for (const t of list) {
      const b = el(
        'button',
        {
          type: 'button',
          class: 'rounded-[var(--s-radius)] border border-[var(--s-border)] px-4 py-2',
        },
        t.label,
      );
      b.setAttribute('aria-pressed', 'false');
      b.addEventListener('click', () => {
        chosen = t.starts_at;
        times.querySelectorAll('button').forEach((x) => {
          x.setAttribute('aria-pressed', String(x === b));
          x.classList.toggle('bg-[var(--s-brand-soft)]', x === b);
        });
        status.textContent = `${t.label} selected.`;
      });
      times.append(b);
    }
    status.textContent = list.length
      ? `${list.length} free time${list.length === 1 ? '' : 's'}. Choose one.`
      : 'No free times on this day. Try another day.';
  };

  const name = el('input', { type: 'text', class: field, autocomplete: 'name', required: true });
  const phone = el('input', { type: 'tel', class: field, autocomplete: 'tel', required: true });
  const email = el('input', { type: 'email', class: field, autocomplete: 'email' });
  const consent = el('input', { type: 'checkbox', required: true });
  consent.id = `${uid}-consent`;
  const birthday = birthdayRow(uid); // 89: optional, for a birthday treat
  // Sprint 110: news and offers (campaigns) — the customer's choice, never ticked for them.
  const news = el('input', { type: 'checkbox' });
  news.id = `${uid}-news`;
  const trap = el('input', { type: 'text', name: 'website', tabIndex: -1, autocomplete: 'off' });
  const trapWrap = el('div', { class: 'absolute -left-[9999px]' }, trap);
  trapWrap.setAttribute('aria-hidden', 'true');
  const submit = el('button', { type: 'submit', class: button }, 'Book');
  const form = el(
    'form',
    { class: 'grid gap-4' },
    ...(branches.length ? [labelled('Branch', branchSelect)] : []),
    labelled('Service', serviceSelect),
    labelled('With', memberSelect),
    where,
    onlineNote,
    labelled('Day', dateInput),
    times,
    labelled('Your name', name),
    labelled('Phone', phone),
    labelled('Email (optional: we also send your confirmation here)', email),
    healthBox,
    el(
      'div',
      { class: 'flex items-start gap-2' },
      consent,
      el('label', { htmlFor: consent.id }, 'I agree to be contacted about my booking.'),
    ),
    // Sprint 134a: a shorter form — the optional extras fold away until the customer wants them.
    el(
      'details',
      { class: 'rounded-[var(--s-radius)] border border-[var(--s-border)] px-4 py-3' },
      el(
        'summary',
        { class: 'cursor-pointer font-medium' },
        'Coupon, birthday treat or news (optional)',
      ),
      el(
        'div',
        { class: 'mt-3 grid gap-4' },
        el(
          'div',
          { class: 'flex items-start gap-2' },
          news,
          el('label', { htmlFor: news.id }, 'Send me news and offers (optional).'),
        ),
        birthday.row,
        bookCoupon.row,
      ),
    ),
    bookWallet.row,
    trapWrap,
    submit,
    status,
  );
  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    if (!chosen) {
      status.textContent = 'Please choose a time first.';
      return;
    }
    submit.disabled = true;
    const r = await fetch(api, {
      method: 'POST',
      headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
      body: JSON.stringify({
        service: serviceSelect.value,
        branch: branches.length ? branchSelect.value : null,
        member: memberSelect.value || null,
        online: isOnline(),
        health_consent: health !== null && isOnline() ? healthConsent.checked : null,
        starts_at: chosen,
        name: name.value,
        phone: phone.value,
        email: email.value || null,
        consent: consent.checked ? '1' : null,
        news: news.checked,
        ...birthday.payload(),
        wallet: bookWallet.payload(),
        coupon: bookCoupon.value(),
        website: trap.value,
      }),
    }).catch(() => null);
    submit.disabled = false;
    const data = r
      ? ((await r.json().catch(() => ({}))) as {
          when?: string;
          service?: string;
          message?: string;
          errors?: Record<string, string[]>;
        })
      : {};
    if (r?.status === 201 && (data as { pay_url?: string }).pay_url) {
      status.textContent = 'Taking you to pay…';
      window.location.assign((data as { pay_url: string }).pay_url); // Paystack's secure checkout
      return;
    }
    if (r?.status === 201) {
      const done = el(
        'div',
        { tabIndex: -1, class: 'grid gap-2' },
        el('h3', { class: 'text-xl font-semibold' }, 'You’re booked'),
        el('p', {}, `${data.service ?? 'Your booking'} — ${data.when ?? ''}.`),
        ...((data as { manage_url?: string }).manage_url
          ? [
              el(
                'a',
                { href: (data as { manage_url: string }).manage_url, class: 'underline' },
                'Change or cancel this booking',
              ),
            ]
          : []),
      );
      root.replaceChildren(done);
      done.focus();
      return;
    }
    status.textContent =
      data.message ??
      Object.values(data.errors ?? {})[0]?.[0] ??
      'Something went wrong. Please try again.';
    if (r?.status === 409) void refreshTimes(); // taken a moment ago: show what's still free
  });

  serviceSelect.addEventListener('change', () => bookWallet.update(priceNow()));
  serviceSelect.addEventListener('change', () => {
    refreshWhere();
    refreshHealth();
    refreshMembers();
    void refreshTimes();
  });
  memberSelect.addEventListener('change', () => void refreshTimes());
  dateInput.addEventListener('change', () => void refreshTimes());
  branchSelect.addEventListener('change', () => bookWallet.update(priceNow()));
  branchSelect.addEventListener('change', () => {
    fillServices();
    refreshWhere();
    refreshHealth();
    refreshMembers();
    void refreshTimes();
  });
  refreshMembers();
  refreshWhere();
  refreshHealth();
  where.addEventListener('change', refreshHealth);
  root.replaceChildren(form);
  void refreshTimes();
  void offerClasses(root, api);
}

/**
 * Sprint 110: a business with group classes as well as appointments (a physio's Pilates class) shows them from the
 * same booking section — the class list opens in its place.
 */
async function offerClasses(root: HTMLElement, api: string): Promise<void> {
  let body: { classes?: unknown[] } | null;
  try {
    const r = await fetch(`${api}/classes`, { headers: { Accept: 'application/json' } });
    body = r.ok ? ((await r.json()) as { classes?: unknown[] }) : null;
  } catch {
    return; // no classes to offer: the booking form stays as it is
  }
  if (!body?.classes?.length) return;
  const open = el(
    'button',
    { type: 'button', class: `${button} justify-self-start` },
    'See our group classes',
  );
  const row = el(
    'p',
    { class: 'mt-6 grid gap-2 border-t border-[var(--s-border)] pt-4' },
    el('span', {}, 'We run group classes too.'),
    open,
  );
  open.addEventListener('click', () => {
    const list = el('div', {});
    list.dataset.api = api;
    root.replaceChildren(list);
    void classes(list);
  });
  root.append(row);
}

/* Tables: guests → day → free time → details → confirmation (restaurants). Same safeguards as booking. */
async function tables(root: HTMLElement): Promise<void> {
  const api = `${root.dataset.api ?? '/book'}/tables`;
  const today = new Date();
  const iso = (d: Date) =>
    `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
  const first = await fetch(`${api}/times?date=${iso(today)}&party=2`, {
    headers: { Accept: 'application/json' },
  }).catch(() => null);
  if (!first?.ok) return; // tables not taken online: keep the "call or message us" fallback
  const maxParty = ((await first.json()) as { max_party: number | null }).max_party ?? 8;

  const status = el('p', { class: 'text-sm text-[var(--s-fg-muted)]' });
  status.setAttribute('role', 'status');
  const uid = Math.random().toString(36).slice(2, 8);
  const labelled = (text: string, control: HTMLElement) => {
    control.id = `${uid}-${text.replace(/\W+/g, '-').toLowerCase()}`;
    return el('div', {}, el('label', { htmlFor: control.id, class: 'font-medium' }, text), control);
  };
  const party = el('select', { class: field });
  for (let n = 1; n <= maxParty; n++)
    party.append(
      el('option', { value: String(n), selected: n === 2 }, `${n} guest${n === 1 ? '' : 's'}`),
    );
  const dateInput = el('input', {
    type: 'date',
    class: field,
    value: iso(today),
    min: iso(today),
    max: iso(new Date(today.getTime() + 60 * 864e5)),
  });
  // Sprint 133c: the restaurant's "Find a table" bar opens this with its date and party size (?date=&guests=).
  const asked = new URLSearchParams(location.search);
  const askedDate = asked.get('date') ?? '';
  if (
    /^\d{4}-\d{2}-\d{2}$/.test(askedDate) &&
    askedDate >= dateInput.min &&
    askedDate <= dateInput.max
  )
    dateInput.value = askedDate;
  const askedParty = Number(asked.get('guests') ?? '');
  if (Number.isInteger(askedParty) && askedParty >= 1 && askedParty <= maxParty)
    party.value = String(askedParty);
  const times = el('div', { class: 'mt-2 flex flex-wrap gap-2' });
  times.setAttribute('role', 'group');
  times.setAttribute('aria-label', 'Free times');
  roving(times);
  let chosen: string | null = null;

  const refreshTimes = async () => {
    chosen = null;
    times.replaceChildren();
    status.textContent = 'Finding free times…';
    const r = await fetch(`${api}/times?date=${dateInput.value}&party=${party.value}`, {
      headers: { Accept: 'application/json' },
    }).catch(() => null);
    const list = r?.ok
      ? ((await r.json()) as { times: { starts_at: string; label: string }[] }).times
      : [];
    for (const t of list) {
      const b = el(
        'button',
        {
          type: 'button',
          class: 'rounded-[var(--s-radius)] border border-[var(--s-border)] px-4 py-2',
        },
        t.label,
      );
      b.setAttribute('aria-pressed', 'false');
      b.addEventListener('click', () => {
        chosen = t.starts_at;
        times.querySelectorAll('button').forEach((x) => {
          x.setAttribute('aria-pressed', String(x === b));
          x.classList.toggle('bg-[var(--s-brand-soft)]', x === b);
        });
        status.textContent = `${t.label} selected.`;
      });
      times.append(b);
    }
    status.textContent = list.length
      ? `${list.length} free time${list.length === 1 ? '' : 's'}. Choose one.`
      : 'No free tables on this day for that many guests. Try another day.';
  };

  const name = el('input', { type: 'text', class: field, autocomplete: 'name', required: true });
  const phone = el('input', { type: 'tel', class: field, autocomplete: 'tel', required: true });
  const email = el('input', { type: 'email', class: field, autocomplete: 'email' });
  const consent = el('input', { type: 'checkbox', required: true });
  consent.id = `${uid}-consent`;
  const trap = el('input', { type: 'text', name: 'website', tabIndex: -1, autocomplete: 'off' });
  const trapWrap = el('div', { class: 'absolute -left-[9999px]' }, trap);
  trapWrap.setAttribute('aria-hidden', 'true');
  const submit = el('button', { type: 'submit', class: button }, 'Reserve');
  const form = el(
    'form',
    { class: 'grid gap-4' },
    labelled('Guests', party),
    labelled('Day', dateInput),
    times,
    labelled('Your name', name),
    labelled('Phone', phone),
    labelled('Email (optional: we also send your confirmation here)', email),
    el(
      'div',
      { class: 'flex items-start gap-2' },
      consent,
      el('label', { htmlFor: consent.id }, 'I agree to be contacted about my reservation.'),
    ),
    trapWrap,
    submit,
    status,
  );
  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    if (!chosen) {
      status.textContent = 'Please choose a time first.';
      return;
    }
    submit.disabled = true;
    const r = await fetch(api, {
      method: 'POST',
      headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
      body: JSON.stringify({
        starts_at: chosen,
        party: Number(party.value),
        name: name.value,
        phone: phone.value,
        email: email.value || null,
        consent: consent.checked ? '1' : null,
        website: trap.value,
      }),
    }).catch(() => null);
    submit.disabled = false;
    const data = r
      ? ((await r.json().catch(() => ({}))) as {
          when?: string;
          service?: string;
          message?: string;
          manage_url?: string;
          errors?: Record<string, string[]>;
        })
      : {};
    if (r?.status === 201) {
      const done = el(
        'div',
        { tabIndex: -1, class: 'grid gap-2' },
        el('h3', { class: 'text-xl font-semibold' }, 'You’re booked'),
        el('p', {}, `${data.service ?? 'Your table'} — ${data.when ?? ''}.`),
        ...(data.manage_url
          ? [
              el(
                'a',
                { href: data.manage_url, class: 'underline' },
                'Change or cancel this reservation',
              ),
            ]
          : []),
      );
      root.replaceChildren(done);
      done.focus();
      return;
    }
    status.textContent =
      data.message ??
      Object.values(data.errors ?? {})[0]?.[0] ??
      'Something went wrong. Please try again.';
    if (r?.status === 409) void refreshTimes();
  });
  party.addEventListener('change', () => void refreshTimes());
  dateInput.addEventListener('change', () => void refreshTimes());
  root.replaceChildren(form);
  void refreshTimes();
}

/* Classes: upcoming class → details → confirmation. Same safeguards as booking. */
async function classes(root: HTMLElement): Promise<void> {
  const classCoupon = couponField(
    `${(root.dataset.api ?? '/classes').replace(/\W/g, '')}-class-coupon`,
    'Coupon code (optional)',
  );
  const classWallet = walletOption(
    `${(root.dataset.api ?? '/classes').replace(/\W/g, '')}-class-wallet`,
    (c) => `Use ${randOf(c)} from your wallet`,
  );
  const api = `${root.dataset.api ?? '/book'}/classes`;
  const first = await fetch(api, { headers: { Accept: 'application/json' } }).catch(() => null);
  if (!first?.ok) return; // keep the "call or message us" fallback
  type ClassItem = {
    id: string;
    title: string;
    online: boolean;
    when: string;
    minutes: number;
    price_cents: number;
    places_left: number;
    registration?: string | null;
  };
  const firstBody = (await first.json()) as { classes: ClassItem[]; health?: HealthTerms };
  let list = firstBody.classes;
  const health = firstBody.health ?? null;
  const healthConsent = el('input', { type: 'checkbox' });
  const healthBox = el(
    'div',
    {
      class: 'flex items-start gap-2 rounded-[var(--s-radius)] border border-[var(--s-border)] p-3',
    },
    healthConsent,
  );
  const refreshHealth = () => {
    const needed = health !== null && list.find((c) => c.id === chosen)?.online === true;
    healthBox.hidden = !needed;
    healthConsent.required = needed;
  };

  const status = el('p', { class: 'text-sm text-[var(--s-fg-muted)]' });
  status.setAttribute('role', 'status');
  const uid = Math.random().toString(36).slice(2, 8);
  const labelled = (text: string, control: HTMLElement) => {
    control.id = `${uid}-${text.replace(/\W+/g, '-').toLowerCase()}`;
    return el('div', {}, el('label', { htmlFor: control.id, class: 'font-medium' }, text), control);
  };
  const picker = el('div', { class: 'grid gap-2' });
  picker.setAttribute('role', 'group');
  picker.setAttribute('aria-label', 'Upcoming classes');
  roving(picker);
  let chosen: string | null = null;
  const draw = () => {
    picker.replaceChildren();
    if (list.length === 0) {
      status.textContent = 'No classes in the next two weeks. Please check back soon.';
      return;
    }
    for (const c of list) {
      const full = c.places_left < 1;
      const price = c.price_cents
        ? ` · R${(c.price_cents / 100).toFixed(c.price_cents % 100 ? 2 : 0)}`
        : '';
      const b = el(
        'button',
        {
          type: 'button',
          disabled: full,
          class: 'rounded-[var(--s-radius)] border border-[var(--s-border)] px-4 py-2 text-left',
        },
        `${c.title} — ${c.when} · ${c.minutes} min${c.online ? ' · Online' : ''}${c.registration ? ` · ${c.registration}` : ''}${price} · ${full ? 'Full' : `${c.places_left} place${c.places_left === 1 ? '' : 's'} left`}`,
      );
      b.setAttribute('aria-pressed', String(chosen === c.id));
      b.addEventListener('click', () => {
        chosen = c.id;
        classWallet.update(c.price_cents); // the class's price is what's paid
        picker.querySelectorAll('button').forEach((x) => {
          x.setAttribute('aria-pressed', String(x === b));
          x.classList.toggle('bg-[var(--s-brand-soft)]', x === b);
        });
        status.textContent = `${c.title} selected.`;
        refreshHealth();
      });
      picker.append(b);
    }
  };
  const refresh = async () => {
    const r = await fetch(api, { headers: { Accept: 'application/json' } }).catch(() => null);
    list = r?.ok ? ((await r.json()) as { classes: ClassItem[] }).classes : [];
    chosen = null;
    draw();
    refreshHealth();
  };

  const name = el('input', { type: 'text', class: field, autocomplete: 'name', required: true });
  const phone = el('input', { type: 'tel', class: field, autocomplete: 'tel', required: true });
  const email = el('input', { type: 'email', class: field, autocomplete: 'email' });
  const consent = el('input', { type: 'checkbox', required: true });
  consent.id = `${uid}-consent`;
  healthConsent.id = `${uid}-health-consent`;
  healthBox.append(el('label', { htmlFor: healthConsent.id }, health?.consent ?? ''));
  const trap = el('input', { type: 'text', name: 'website', tabIndex: -1, autocomplete: 'off' });
  const trapWrap = el('div', { class: 'absolute -left-[9999px]' }, trap);
  trapWrap.setAttribute('aria-hidden', 'true');
  const submit = el('button', { type: 'submit', class: button }, 'Book my place');
  const form = el(
    'form',
    { class: 'grid gap-4' },
    picker,
    labelled('Your name', name),
    labelled('Phone', phone),
    labelled('Email (optional: we also send your confirmation here)', email),
    healthBox,
    el(
      'div',
      { class: 'flex items-start gap-2' },
      consent,
      el('label', { htmlFor: consent.id }, 'I agree to be contacted about my class.'),
    ),
    classCoupon.row,
    classWallet.row,
    trapWrap,
    submit,
    status,
  );
  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    if (!chosen) {
      status.textContent = 'Please choose a class first.';
      return;
    }
    submit.disabled = true;
    const r = await fetch(`${api}/${chosen}`, {
      method: 'POST',
      headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
      body: JSON.stringify({
        name: name.value,
        phone: phone.value,
        email: email.value || null,
        consent: consent.checked ? '1' : null,
        health_consent: healthBox.hidden ? null : healthConsent.checked,
        wallet: classWallet.payload(),
        coupon: classCoupon.value(),
        website: trap.value,
      }),
    }).catch(() => null);
    submit.disabled = false;
    const data = r
      ? ((await r.json().catch(() => ({}))) as {
          when?: string;
          service?: string;
          message?: string;
          manage_url?: string;
          errors?: Record<string, string[]>;
        })
      : {};
    if (r?.status === 201 && (data as { pay_url?: string }).pay_url) {
      status.textContent = 'Taking you to pay…';
      window.location.assign((data as { pay_url: string }).pay_url); // Paystack's secure checkout
      return;
    }
    if (r?.status === 201) {
      const done = el(
        'div',
        { tabIndex: -1, class: 'grid gap-2' },
        el('h3', { class: 'text-xl font-semibold' }, 'You’re booked'),
        el('p', {}, `${data.service ?? 'Your class'} — ${data.when ?? ''}.`),
        ...(data.manage_url
          ? [el('a', { href: data.manage_url, class: 'underline' }, 'Change or cancel this place')]
          : []),
      );
      root.replaceChildren(done);
      done.focus();
      return;
    }
    status.textContent =
      data.message ??
      Object.values(data.errors ?? {})[0]?.[0] ??
      'Something went wrong. Please try again.';
    if (r?.status === 409) void refresh();
  });
  root.replaceChildren(form);
  draw();
  refreshHealth(); // hidden until an online class is chosen
}

/* ---------- Shop: the cart lives in the shopper's browser; the server re-checks every price and stock level. ---------- */
type CartLine = { variant: string; quantity: number };
const CART_KEY = 'wurk-cart';
const readCart = (): CartLine[] => {
  try {
    const raw = JSON.parse(localStorage.getItem(CART_KEY) ?? '[]') as unknown;
    return Array.isArray(raw)
      ? (raw as CartLine[]).filter((l) => typeof l?.variant === 'string' && Number(l.quantity) > 0)
      : [];
  } catch {
    return [];
  }
};
const writeCart = (lines: CartLine[]) => {
  try {
    if (lines.length) localStorage.setItem(CART_KEY, JSON.stringify(lines));
    else localStorage.removeItem(CART_KEY);
  } catch {
    /* storage blocked: the cart lasts this page only */
  }
  document.dispatchEvent(new CustomEvent('wurk-cart')); // 123.1: the header's count follows
};

/* 124: the saved cart's token, and where this visit came from (kept for the session; only a source name, never a person). */
const TOKEN_KEY = 'wurk-cart-token';
const SOURCE_KEY = 'wurk-source';
const cartToken = (): string | null => {
  try {
    return localStorage.getItem(TOKEN_KEY);
  } catch {
    return null;
  }
};
const setCartToken = (t: string) => {
  try {
    localStorage.setItem(TOKEN_KEY, t);
  } catch {
    /* storage blocked */
  }
};
function classifySource(ref: string | null, referrer: string): string {
  if (ref) return ref.toLowerCase().slice(0, 30);
  const host = (() => {
    try {
      return referrer ? new URL(referrer).hostname : '';
    } catch {
      return '';
    }
  })();
  if (host === '' || host === location.hostname) return 'direct';
  const known: [RegExp, string][] = [
    [/whatsapp|wa\.me/, 'whatsapp'],
    [/facebook|fb\.|messenger/, 'facebook'],
    [/instagram/, 'instagram'],
    [/google\./, 'google'],
    [/tiktok/, 'tiktok'],
    [/(^|\.)(t\.co|x\.com|twitter\.com)$/, 'x'],
    [/mail/, 'email'],
  ];
  return known.find(([re]) => re.test(host))?.[1] ?? 'other';
}
const visitSource = (): string | null => {
  try {
    return sessionStorage.getItem(SOURCE_KEY);
  } catch {
    return null;
  }
};
/** Once per visit, on a business that sells: count where the visitor came from. */
export function countVisit(doc: Document = document): void {
  if (!doc.querySelector('[data-island="cart-count"]')) return; // not selling: nothing to count
  try {
    if (sessionStorage.getItem(SOURCE_KEY) !== null) return;
    const source = classifySource(new URLSearchParams(location.search).get('ref'), doc.referrer);
    sessionStorage.setItem(SOURCE_KEY, source);
    void fetch('/shop/event', {
      method: 'POST',
      headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
      body: JSON.stringify({ type: 'visit', source }),
      keepalive: true,
    }).catch(() => undefined);
  } catch {
    /* storage blocked: not counted */
  }
}
const shopEvent = (type: 'view' | 'add', slug: string) =>
  void fetch('/shop/event', {
    method: 'POST',
    headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
    body: JSON.stringify({ type, slug }),
    keepalive: true,
  }).catch(() => undefined);
/** 124.1: /cart?resume=TOKEN (a reminder's link) — the saved cart comes back; ?coupon= fills in the code. */
async function resumeFromLink(): Promise<void> {
  const q = new URLSearchParams(location.search);
  const token = q.get('resume');
  if (!token) return;
  const r = await fetch(`/cart/saved/${encodeURIComponent(token)}`, {
    headers: { Accept: 'application/json' },
  }).catch(() => null);
  if (r?.ok) {
    const { lines } = (await r.json()) as { lines: CartLine[] };
    writeCart(lines);
    setCartToken(token);
  }
  const code = q.get('coupon');
  if (code) {
    try {
      sessionStorage.setItem('wurk-coupon', code);
    } catch {
      /* storage blocked */
    }
  }
  q.delete('resume');
  history.replaceState(null, '', location.pathname + (q.toString() ? `?${q}` : ''));
}

/** 123.1: the header's cart, with how many things are in it, on every page; kept up to date in this tab and others. */
function cartCount(root: HTMLElement) {
  const badge = root.querySelector<HTMLElement>('[data-count]');
  const show = () => {
    const n = readCart().reduce((sum, l) => sum + Number(l.quantity), 0);
    if (badge) {
      badge.textContent = n > 99 ? '99+' : String(n);
      badge.hidden = n === 0;
    }
    root.setAttribute(
      'aria-label',
      n === 0 ? 'Cart, empty' : `Cart, ${n} item${n === 1 ? '' : 's'}`,
    );
  };
  show();
  document.addEventListener('wurk-cart', show);
  window.addEventListener('storage', (e) => e.key === CART_KEY && show());
}
const randOf = (c: number) => money(c); // the business's currency, from <html data-currency> (25.1b)

/**
 * A cart link from the AI receptionist (Sprint 19.2c): /cart?add=variant:2,variant:1 adds those items to this
 * browser's cart, then the address is cleaned so a reload doesn't add them twice. Prices and stock are re-checked
 * by the server as always; unknown variants simply drop out when priced.
 */
export function addFromLink(search: string = location.search): number {
  const add = new URLSearchParams(search).get('add');
  if (!add) return 0;
  const cart = readCart();
  let added = 0;
  for (const part of add.split(',').slice(0, 20)) {
    const [variant, qty] = part.split(':');
    const quantity = Math.min(Math.max(Number.parseInt(qty ?? '1', 10) || 1, 1), 99);
    if (!variant || !/^[A-Za-z0-9]{10,40}$/.test(variant)) continue;
    const line = cart.find((l) => l.variant === variant);
    if (line) line.quantity = Math.max(line.quantity, quantity);
    else cart.push({ variant, quantity });
    added++;
  }
  writeCart(cart);
  try {
    history.replaceState(null, '', location.pathname);
  } catch {
    /* sandboxed: harmless */
  }
  return added;
}

/** An optional coupon code on a booking or class form (Sprint 15.3b); the server applies it to what's paid online. */
function couponField(fieldId: string, wording: string) {
  const input = el('input', {
    type: 'text',
    class: field,
    autocomplete: 'off',
  });
  input.id = fieldId;
  const row = el(
    'div',
    { class: 'grid gap-1' },
    el('label', { htmlFor: input.id }, wording),
    input,
  );
  return { row, value: () => (input.value.trim() === '' ? null : input.value.trim()) };
}

/**
 * "Use up to R… from your wallet" for a customer signed in to this business's portal (Sprint 13.6c). update() asks for
 * the usable amount on a total; a newer update discards an older, slower answer.
 */
function walletOption(fieldId: string, wording: (cents: number) => string) {
  const box = el('input', { type: 'checkbox' });
  box.id = fieldId;
  const label = el('label', { htmlFor: box.id }, '');
  const row = el('div', { class: 'flex items-start gap-2' }, box, label);
  row.hidden = true;
  let pass: { pass: string; cents: number } | null = null;
  let asked = 0;
  const update = (totalCents: number) => {
    const mine = ++asked;
    pass = null;
    row.hidden = true;
    box.checked = false;
    if (totalCents <= 0) return;
    // Started inside a promise, so nothing about the wallet can ever stop the form from working.
    void Promise.resolve()
      .then(() =>
        fetch(`/account/wallet-pass?total=${totalCents}`, {
          headers: { Accept: 'application/json' },
          credentials: 'same-origin',
        }),
      )
      .then((r) =>
        r.ok
          ? (r.json() as Promise<{ signed_in: boolean; usable_cents?: number; pass?: string }>)
          : null,
      )
      .then((w) => {
        if (mine !== asked || !w?.signed_in || !w.pass || (w.usable_cents ?? 0) <= 0) return;
        pass = { pass: w.pass, cents: w.usable_cents ?? 0 };
        label.textContent = wording(pass.cents);
        row.hidden = false;
      })
      .catch(() => undefined); // not signed in, or the portal isn't available: book as usual
  };
  return { row, update, payload: () => (box.checked && pass ? pass : null) };
}

/*
 * Sprint 89: an optional birthday (day and month) on the booking form, and whether the customer would like a
 * birthday treat — ticking it is agreeing to hear from the business, so it's never ticked for them.
 */
function birthdayRow(uid: string): {
  row: HTMLElement;
  payload: () => { birth_day: number | null; birth_month: number | null; birthday_treat: boolean };
} {
  const months = [
    'January',
    'February',
    'March',
    'April',
    'May',
    'June',
    'July',
    'August',
    'September',
    'October',
    'November',
    'December',
  ];
  const day = el('select', { class: field }, el('option', { value: '' }, 'Day'));
  for (let d = 1; d <= 31; d++) day.append(el('option', { value: String(d) }, String(d)));
  const month = el('select', { class: field }, el('option', { value: '' }, 'Month'));
  months.forEach((m, i) => month.append(el('option', { value: String(i + 1) }, m)));
  day.setAttribute('aria-label', 'Birthday: day');
  month.setAttribute('aria-label', 'Birthday: month');
  const treat = el('input', { type: 'checkbox' });
  treat.id = `${uid}-birthday-treat`;
  const row = el(
    'fieldset',
    { class: 'grid gap-2' },
    el('legend', { class: 'font-medium' }, 'Birthday (optional)'),
    el('div', { class: 'flex gap-2' }, day, month),
    el(
      'div',
      { class: 'flex items-start gap-2' },
      treat,
      el('label', { htmlFor: treat.id }, 'Send me a birthday treat and the odd special offer.'),
    ),
  );
  return {
    row,
    payload: () => {
      const both = day.value !== '' && month.value !== '';
      return {
        birth_day: both ? Number(day.value) : null,
        birth_month: both ? Number(month.value) : null,
        birthday_treat: both && treat.checked,
      };
    },
  };
}

/* Add to cart (product pages). 123.2: colour circles and size buttons, the photo follows the colour, sold-out
   choices greyed out, "Only 2 left", buy more pay less, and "tell me when it's back". */
type BuyVariant = {
  id: string;
  label: string | null;
  price_cents: number;
  compare_at_cents?: number | null;
  in_stock: boolean;
  values?: Record<string, string>;
  photo?: string | null;
  left?: number | null;
};
const COLOURS: Record<string, string> = {
  black: '#111111',
  white: '#ffffff',
  grey: '#8a8a8a',
  gray: '#8a8a8a',
  silver: '#c0c0c0',
  red: '#d32f2f',
  maroon: '#7b1e2b',
  burgundy: '#800020',
  pink: '#f48fb1',
  orange: '#f57c00',
  yellow: '#fbc02d',
  gold: '#d4af37',
  green: '#2e7d32',
  olive: '#6b8e23',
  mint: '#98d8c8',
  blue: '#1e63c4',
  navy: '#1b2a4a',
  teal: '#008080',
  turquoise: '#40e0d0',
  purple: '#6a1b9a',
  lilac: '#c8a2c8',
  brown: '#6d4c41',
  tan: '#d2b48c',
  beige: '#e8dcc4',
  cream: '#f3ead3',
  khaki: '#c3b091',
  tortoise: '#7a4a24',
  denim: '#3b5b8c',
  rose: '#e7a1b0',
  coral: '#ff7f50',
};
const isColourOption = (name: string) => /^(colou?r|kleur|umbala)$/i.test(name.trim());
const swatch = (value: string): string | null => {
  const v = value.trim().toLowerCase();
  if (/^#[0-9a-f]{3,8}$/.test(v)) return v;
  return COLOURS[v] ?? COLOURS[v.split(/\s+/).pop() ?? ''] ?? null;
};

function addToCart(root: HTMLElement): void {
  const variants = JSON.parse(root.dataset.variants ?? '[]') as BuyVariant[];
  const options = (JSON.parse(root.dataset.options ?? '[]') as string[]).filter(
    (o) => o.trim() !== '',
  );
  const breaks = JSON.parse(root.dataset.breaks ?? '[]') as { min: number; percent: number }[];
  const page = root.closest('section') ?? document;
  const priceEl = page.querySelector<HTMLElement>('[data-price]');
  const stockEl = page.querySelector<HTMLElement>('[data-stock]');
  const uid = Math.random().toString(36).slice(2, 8);
  const status = el('p', { class: 'text-sm' });
  status.setAttribute('role', 'status');

  // What's chosen for each option (Colour: Black, Size: M); without option values, one list of choices.
  const byValues =
    options.length > 0 && variants.every((v) => v.values && Object.keys(v.values).length > 0);
  const chosen: Record<string, string> = {};
  let current: BuyVariant | undefined = variants.find((v) => v.in_stock) ?? variants[0];
  if (byValues && current?.values) Object.assign(chosen, current.values);
  const match = () =>
    byValues
      ? variants.find((v) => options.every((o) => (v.values ?? {})[o] === chosen[o]))
      : current;
  // Could this value still be bought, with the other choices as they are?
  const possible = (option: string, value: string) =>
    variants.some(
      (v) =>
        v.in_stock &&
        (v.values ?? {})[option] === value &&
        options.every((o) => o === option || (v.values ?? {})[o] === chosen[o]),
    );

  const pickers = el('div', { class: 'grid gap-4' });
  const drawPickers = () => {
    pickers.replaceChildren();
    if (byValues) {
      for (const option of options) {
        const values = [
          ...new Set(variants.map((v) => (v.values ?? {})[option]).filter((x): x is string => !!x)),
        ];
        const group = el('div', { class: 'flex flex-wrap gap-2' });
        group.setAttribute('role', 'radiogroup');
        group.setAttribute('aria-label', option);
        for (const value of values) {
          const colour = isColourOption(option) ? swatch(value) : null;
          const on = chosen[option] === value;
          const can = possible(option, value);
          const b = el('button', {
            type: 'button',
            class: colour
              ? `relative size-10 rounded-full border border-[var(--s-border)] ${on ? 'ring-2 ring-[var(--s-brand)] ring-offset-2' : ''} ${can ? '' : 'opacity-40'}`
              : `min-h-11 min-w-11 rounded-[var(--s-radius)] border px-4 text-sm font-medium ${on ? 'border-[var(--s-brand)] bg-[var(--s-brand)] text-[var(--s-on-brand)]' : 'border-[var(--s-border)]'} ${can ? '' : 'text-[var(--s-fg-muted)] line-through'}`,
          });
          b.setAttribute('role', 'radio');
          b.setAttribute('aria-checked', String(on));
          b.setAttribute('aria-label', `${value}${can ? '' : ', sold out'}`);
          if (colour) b.style.background = colour;
          else b.textContent = value;
          b.title = value;
          b.addEventListener('click', () => {
            chosen[option] = value;
            current = match();
            update();
            drawPickers();
            (
              pickers.querySelector(`[aria-label^="${CSS.escape(value)}"]`) as HTMLElement | null
            )?.focus();
          });
          group.append(b);
        }
        pickers.append(
          el(
            'div',
            { class: 'grid gap-2' },
            el(
              'p',
              { class: 'font-medium' },
              option,
              el(
                'span',
                { class: 'font-normal text-[var(--s-fg-muted)]' },
                chosen[option] ? `: ${chosen[option]}` : '',
              ),
            ),
            group,
          ),
        );
      }
    } else if (variants.length > 1) {
      const choose = el('select', { class: field });
      choose.id = `${uid}-variant`;
      for (const v of variants)
        choose.append(
          el(
            'option',
            { value: v.id, disabled: !v.in_stock, selected: v.id === current?.id },
            `${v.label ?? root.dataset.product ?? ''} — ${randOf(v.price_cents)}${v.in_stock ? '' : ' (sold out)'}`,
          ),
        );
      choose.addEventListener('change', () => {
        current = variants.find((v) => v.id === choose.value);
        update();
      });
      pickers.append(
        el('div', {}, el('label', { htmlFor: choose.id, class: 'font-medium' }, 'Choose'), choose),
      );
    }
  };

  const qty = el('input', { type: 'number', min: '1', max: '50', value: '1', class: field });
  qty.id = `${uid}-qty`;
  const add = el(
    'button',
    { type: 'submit', class: `${button} min-h-12 w-full sm:w-auto` },
    'Add to cart',
  );
  const saving = el('p', { class: 'text-sm font-medium text-[var(--s-fg-muted)]' });
  const alert = el('div', { class: 'grid gap-2' });

  const update = () => {
    const v = current;
    const n = Math.max(1, Number(qty.value) || 1);
    const percent = breaks.reduce((p, b) => (n >= b.min ? b.percent : p), 0);
    if (priceEl && v) {
      const each = Math.round((v.price_cents * (100 - percent)) / 100);
      priceEl.replaceChildren(el('span', {}, randOf(each)));
      if (percent > 0)
        priceEl.append(
          el('s', { class: 'text-lg text-[var(--s-fg-muted)]' }, randOf(v.price_cents)),
        );
      else if (v.compare_at_cents)
        priceEl.append(
          el('s', { class: 'text-lg text-[var(--s-fg-muted)]' }, randOf(v.compare_at_cents)),
        );
    }
    const next = breaks.find((b) => b.min > n);
    saving.textContent =
      percent > 0
        ? `${percent}% off each for ${n} or more.`
        : next
          ? `Buy ${next.min} or more and save ${next.percent}% on each.`
          : '';
    if (stockEl)
      stockEl.textContent = !v
        ? 'Not available in that combination'
        : !v.in_stock
          ? 'Sold out'
          : v.left
            ? `Only ${v.left} left`
            : 'In stock';
    add.disabled = !v || !v.in_stock;
    add.textContent = !v || v.in_stock ? 'Add to cart' : 'Sold out';
    if (v?.photo)
      root
        .closest('section')
        ?.querySelector<HTMLElement>('[data-island="product-gallery"]')
        ?.dispatchEvent(new CustomEvent('wurk-photo', { detail: v.photo }));
    alert.replaceChildren();
    if (v && !v.in_stock) alert.append(backInStock(v.id));
  };
  qty.addEventListener('input', update);

  const form = el('form', { class: 'grid gap-4' });
  form.append(
    pickers,
    el(
      'div',
      { class: 'flex flex-wrap items-end gap-3' },
      el(
        'div',
        { class: 'w-28' },
        el('label', { htmlFor: qty.id, class: 'font-medium' }, 'Quantity'),
        qty,
      ),
      add,
    ),
    saving,
    alert,
    status,
  );
  form.addEventListener('submit', (e) => {
    e.preventDefault();
    const v = current;
    if (!v || !v.in_stock) return;
    const quantity = Math.min(50, Math.max(1, Number(qty.value) || 1));
    const cart = readCart();
    const line = cart.find((l) => l.variant === v.id);
    if (line) line.quantity = Math.min(50, line.quantity + quantity);
    else cart.push({ variant: v.id, quantity });
    writeCart(cart);
    const slug = location.pathname.match(/^\/shop\/([a-z0-9-]+)/)?.[1];
    if (slug) shopEvent('add', slug); // 124.4
    const count = cart.reduce((m, l) => m + l.quantity, 0);
    status.replaceChildren(
      `Added to your cart (${count} item${count === 1 ? '' : 's'}). `,
      el('a', { href: '/cart', class: 'font-semibold underline' }, 'View cart and check out'),
    );
  });
  drawPickers();
  update();
  root.replaceChildren(form);
}

/** 123.5: "Tell me when it's back" for a sold-out choice — an email or number, nothing else. */
function backInStock(variant: string): HTMLElement {
  const uid = Math.random().toString(36).slice(2, 8);
  const contact = el('input', {
    type: 'text',
    class: field,
    autocomplete: 'email',
    placeholder: 'Email or mobile number',
  });
  contact.id = `${uid}-alert`;
  const send = el(
    'button',
    {
      type: 'submit',
      class: 'rounded-[var(--s-radius)] border border-[var(--s-border)] px-4 py-3 font-semibold',
    },
    'Tell me when it’s back',
  );
  const said = el('p', { class: 'text-sm' });
  said.setAttribute('role', 'status');
  const form = el(
    'form',
    { class: 'grid gap-2 rounded-[var(--s-radius)] bg-[var(--s-surface)] p-4' },
    el(
      'label',
      { htmlFor: contact.id, class: 'font-medium' },
      'Sold out — we can let you know when it’s back',
    ),
    el(
      'div',
      { class: 'flex flex-wrap gap-2' },
      el('div', { class: 'min-w-0 flex-1' }, contact),
      send,
    ),
    said,
  );
  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    if (contact.value.trim() === '') return;
    send.disabled = true;
    const r = await fetch('/shop/back-in-stock', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
      body: JSON.stringify({ variant, contact: contact.value.trim() }),
    }).catch(() => null);
    send.disabled = false;
    said.textContent = r?.ok
      ? 'Done — we’ll tell you once, as soon as it’s back.'
      : (((await r?.json().catch(() => null)) as { message?: string } | null)?.message ??
        'That didn’t go through. Please try again.');
  });
  return form;
}

/** 123.2: the product's photos — tap a thumbnail, swipe on a phone, tap the big photo to see it full size. */
function productGallery(root: HTMLElement): void {
  const main = root.querySelector<HTMLImageElement>('[data-main]');
  if (!main) return;
  const thumbs = [...root.querySelectorAll<HTMLButtonElement>('[data-thumb]')];
  const photos = thumbs.map((t) => t.dataset.thumb ?? '');
  let at = 0;
  const show = (src: string) => {
    main.removeAttribute('srcset');
    main.src = src;
    at = Math.max(0, photos.indexOf(src));
    thumbs.forEach((t) => t.setAttribute('aria-pressed', String(t.dataset.thumb === src)));
  };
  thumbs.forEach((t) => t.addEventListener('click', () => show(t.dataset.thumb ?? '')));
  root.addEventListener('wurk-photo', (e) => show((e as CustomEvent<string>).detail));
  let startX: number | null = null;
  main.addEventListener('touchstart', (e) => (startX = e.touches[0]?.clientX ?? null), {
    passive: true,
  });
  main.addEventListener('touchend', (e) => {
    const endX = e.changedTouches[0]?.clientX ?? null;
    if (startX === null || endX === null || photos.length < 2 || Math.abs(endX - startX) < 40)
      return;
    show(
      photos[(at + (endX < startX ? 1 : -1) + photos.length) % photos.length] ?? photos[0] ?? '',
    );
  });
  // Full size: a dialog over the page (Escape or the button closes it).
  main.style.cursor = 'zoom-in';
  main.addEventListener('click', () => {
    const big = el('img', {
      src: main.src,
      alt: main.alt,
      class: 'max-h-[90vh] max-w-full object-contain',
    });
    const close = el(
      'button',
      {
        type: 'button',
        class: 'absolute top-4 right-4 rounded-full bg-white/90 px-4 py-2 font-semibold text-black',
      },
      'Close',
    );
    const dialog = el(
      'dialog',
      {
        class:
          's-lightbox fixed inset-0 z-50 grid h-full max-h-none w-full max-w-none place-items-center bg-black/90 p-4',
      },
      big,
      close,
    );
    dialog.setAttribute('aria-label', main.alt);
    close.addEventListener('click', () => dialog.close());
    dialog.addEventListener('close', () => dialog.remove());
    dialog.addEventListener('click', (e) => e.target === dialog && dialog.close());
    document.body.append(dialog);
    dialog.showModal();
  });
}

/** 123.4: share a product — the phone's own share sheet where there is one, else WhatsApp, Facebook, X and copy link. */
function share(root: HTMLElement): void {
  const url = location.origin + location.pathname;
  const title = root.dataset.title ?? document.title;
  const link = (href: string, label: string) =>
    el(
      'a',
      {
        href,
        target: '_blank',
        rel: 'noopener',
        class:
          'rounded-full border border-[var(--s-border)] px-3 py-1.5 font-medium hover:bg-[var(--s-surface)]',
      },
      label,
    );
  const copy = el(
    'button',
    {
      type: 'button',
      class:
        'rounded-full border border-[var(--s-border)] px-3 py-1.5 font-medium hover:bg-[var(--s-surface)]',
    },
    'Copy link',
  );
  copy.addEventListener(
    'click',
    () => void navigator.clipboard?.writeText(url).then(() => (copy.textContent = 'Link copied')),
  );
  const items: HTMLElement[] = [
    el('span', { class: 'font-medium text-[var(--s-fg-muted)]' }, 'Share:'),
  ];
  if (typeof navigator.share === 'function') {
    const native = el(
      'button',
      {
        type: 'button',
        class:
          'rounded-full border border-[var(--s-border)] px-3 py-1.5 font-medium hover:bg-[var(--s-surface)]',
      },
      'Share…',
    );
    native.addEventListener(
      'click',
      () => void navigator.share({ title, url }).catch(() => undefined),
    );
    items.push(native);
  }
  items.push(
    // 124.5: each network's link says where it was shared, so the owner sees which one brings buyers.
    link(`https://wa.me/?text=${encodeURIComponent(`${title} — ${url}?ref=whatsapp`)}`, 'WhatsApp'),
    link(
      `https://www.facebook.com/sharer/sharer.php?u=${encodeURIComponent(`${url}?ref=facebook`)}`,
      'Facebook',
    ),
    link(
      `https://twitter.com/intent/tweet?url=${encodeURIComponent(`${url}?ref=x`)}&text=${encodeURIComponent(title)}`,
      'X',
    ),
    copy,
  );
  root.replaceChildren(...items);
}

/** 123.5: "Recently viewed" — kept in this browser only (the last 8 products), this one left out. */
const VIEWED_KEY = 'wurk-viewed';
function recentlyViewed(root: HTMLElement): void {
  type Seen = { slug: string; name: string; photo: string; price: number };
  const read = (): Seen[] | null => {
    try {
      return (JSON.parse(localStorage.getItem(VIEWED_KEY) ?? '[]') as Seen[]).filter(
        (x) => typeof x?.slug === 'string',
      );
    } catch {
      return null;
    }
  };
  const seen = read();
  if (seen === null) return;
  shopEvent('view', root.dataset.slug ?? ''); // 124.4: counted for the shop's numbers (no person)
  const me: Seen = {
    slug: root.dataset.slug ?? '',
    name: root.dataset.name ?? '',
    photo: root.dataset.photo ?? '',
    price: Number(root.dataset.price) || 0,
  };
  const others = seen.filter((s) => s.slug !== me.slug).slice(0, 4);
  try {
    localStorage.setItem(
      VIEWED_KEY,
      JSON.stringify([me, ...seen.filter((s) => s.slug !== me.slug)].slice(0, 8)),
    );
  } catch {
    /* storage blocked */
  }
  if (others.length === 0) return;
  const list = el('ul', { class: 'grid grid-cols-2 gap-4 sm:grid-cols-4' });
  for (const s of others)
    list.append(
      el(
        'li',
        {},
        el(
          'a',
          { href: `/shop/${s.slug}`, class: 'grid gap-2' },
          s.photo
            ? el('img', {
                src: s.photo,
                alt: '',
                loading: 'lazy',
                class: 'aspect-square w-full rounded-[var(--s-radius)] object-cover',
              })
            : el('div', {
                class: 'aspect-square w-full rounded-[var(--s-radius)] bg-[var(--s-surface)]',
              }),
          el('span', { class: 'font-medium' }, s.name),
          el('span', { class: 'text-[var(--s-fg-muted)]' }, randOf(s.price)),
        ),
      ),
    );
  const h = el(
    'h2',
    { class: 'font-[family-name:var(--s-font-display)] text-2xl font-semibold' },
    'Recently viewed',
  );
  root.replaceChildren(el('section', { class: 'mt-14 grid gap-4' }, h, list));
}

/* The cart and checkout (/cart). */
/**
 * Sprint 134a: the takeaway's order box opens the menu as ?mode=delivery&address=… — remembered for this visit, so
 * checkout starts with delivery (or collection) chosen and the address filled in.
 */
export function orderPref(search: string = location.search): { mode?: string; address?: string } {
  const key = 'wurk-order-pref';
  const q = new URLSearchParams(search);
  const mode = q.get('mode') ?? '';
  const address = (q.get('address') ?? '').trim().slice(0, 200);
  try {
    if (/^(delivery|collection)$/.test(mode)) {
      sessionStorage.setItem(key, JSON.stringify({ mode, address }));
      return { mode, address };
    }
    const saved = JSON.parse(sessionStorage.getItem(key) ?? '{}') as {
      mode?: string;
      address?: string;
    };
    return saved && typeof saved === 'object' ? saved : {};
  } catch {
    return {};
  }
}

async function checkout(root: HTMLElement): Promise<void> {
  type Priced = {
    variant: string;
    name: string;
    label: string | null;
    slug: string;
    unit_cents: number;
    quantity: number;
    available: number;
  };
  type Settings = {
    available: boolean;
    card?: boolean;
    offline?: boolean;
    collection: boolean;
    collection_address: string | null;
    delivery: boolean;
    delivery_fee_cents: number;
    delivery_note: string | null;
    branches?: { id: string; name: string; address: string | null }[]; // several branches: where to collect
    branch?: string;
    flat_delivery?: boolean; // the shop's own flat-fee delivery
    couriers?: { courier: boolean; pickup_points: boolean; pickup_rate_cents: number | null };
  };
  let picked: { branch: string | null; fulfilment: string } = {
    branch: null,
    fulfilment: 'collection',
  };
  const uid = Math.random().toString(36).slice(2, 8);
  const status = el('p', { class: 'text-sm' });
  status.setAttribute('role', 'status');
  const empty = () =>
    root.replaceChildren(
      el('p', {}, 'Your cart is empty.'),
      el('a', { href: '/', class: 'font-semibold underline' }, 'Continue shopping'),
    );

  const price = async (): Promise<{ lines: Priced[]; checkout: Settings } | null> => {
    const r = await fetch('/cart/price', {
      method: 'POST',
      headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
      body: JSON.stringify({
        lines: readCart(),
        branch: picked.branch,
        fulfilment: picked.fulfilment,
      }), // stock and prices at the branch that fulfils it
    }).catch(() => null);
    return r?.ok ? ((await r.json()) as { lines: Priced[]; checkout: Settings }) : null;
  };
  addFromLink();
  await resumeFromLink(); // 124.1: a reminder's link puts the saved cart back, on any device
  let data = readCart().length ? await price() : null;
  if (!data || data.lines.length === 0) {
    writeCart([]);
    empty();
    return;
  }
  writeCart(
    data.lines.map((l) => ({
      variant: l.variant,
      quantity: Math.min(l.quantity, Math.max(1, l.available)),
    })),
  ); // drop what's gone
  if (!data.checkout.available) {
    root.replaceChildren(
      el('p', {}, 'Ordering online isn’t available right now. Please contact us to order.'),
    );
    return;
  }

  const list = el('ul', { class: 'grid gap-3' });
  list.setAttribute('aria-label', 'Items in your cart');
  const totals = el('p', { class: 'text-lg font-semibold' });
  const id = (name: string) => `${uid}-${name}`;
  const radio = (value: string, text: string, checked: boolean) => {
    const input = el('input', { type: 'radio', name: `${uid}-how`, value, checked });
    input.id = id(value);
    return {
      input,
      row: el(
        'div',
        { class: 'flex items-start gap-2' },
        input,
        el('label', { htmlFor: input.id }, text),
      ),
    };
  };
  const s = data.checkout;
  const collect = radio(
    'collection',
    `Collect${s.collection_address ? ` — ${s.collection_address}` : ''}`,
    s.collection,
  );
  const deliver = radio(
    'delivery',
    s.flat_delivery === false
      ? 'Delivery'
      : `Delivery — ${randOf(s.delivery_fee_cents)}${s.delivery_note ? ` (${s.delivery_note})` : ''}`,
    !s.collection,
  );
  const how = el(
    'fieldset',
    { class: 'grid gap-2' },
    el('legend', { class: 'font-medium' }, 'How you’ll get it'),
  );
  if (s.collection) how.append(collect.row);
  if (s.delivery) how.append(deliver.row);
  const input = (name: string, type: string, extra: Partial<HTMLInputElement> = {}) => {
    const i = el('input', { type, class: field, ...extra });
    i.id = id(name);
    return i;
  };
  const labelled = (text: string, control: HTMLElement) =>
    el('div', {}, el('label', { htmlFor: control.id, class: 'font-medium' }, text), control);
  const name = input('name', 'text', { autocomplete: 'name', required: true });
  const phone = input('phone', 'tel', { autocomplete: 'tel', required: true });
  const email = input('email', 'email', { autocomplete: 'email' });
  const address = el('textarea', { class: field, rows: 3 });
  address.id = id('address');
  const addressRow = labelled('Delivery address', address);
  // Couriers (several ways to deliver): the shop's own flat fee, a courier at live prices (Bob Go), or a Pargo pickup point.
  const c = s.couriers ?? { courier: false, pickup_points: false, pickup_rate_cents: null };
  const ways: [string, string][] = [
    ...(s.flat_delivery !== false
      ? [['flat', `Our own delivery — ${randOf(s.delivery_fee_cents)}`] as [string, string]]
      : []),
    ...(c.courier ? [['courier', 'Courier (live prices)'] as [string, string]] : []),
    ...(c.pickup_points
      ? [['pickup', `Pargo pickup point — ${randOf(c.pickup_rate_cents ?? 0)}`] as [string, string]]
      : []),
  ];
  const way = el('select', { class: field });
  for (const [v, t] of ways) way.append(el('option', { value: v }, t));
  way.id = id('way');
  const wayRow = labelled('How should we deliver?', way);
  let rate: { service: string; name: string; cents: number } | null = null;
  let point: { code: string; name: string } | null = null;
  const to = {
    street: input('street', 'text'),
    suburb: input('suburb', 'text'),
    city: input('city', 'text'),
    postal_code: input('postal-code', 'text'),
  };
  const rates = el('div', {
    role: 'radiogroup',
    ariaLabel: 'Courier options',
    class: 'grid gap-2',
  });
  const getRates = el(
    'button',
    { type: 'button', class: 'underline justify-self-start' },
    'Get courier prices',
  );
  const courierRow = el(
    'div',
    { class: 'grid gap-3' },
    labelled('Street address', to.street),
    labelled('Suburb', to.suburb),
    labelled('City or town', to.city),
    labelled('Postal code', to.postal_code),
    getRates,
    rates,
  );
  const near = input('near', 'text');
  const points = el('div', {
    role: 'radiogroup',
    ariaLabel: 'Pickup points',
    class: 'grid gap-2',
  });
  const findPoints = el(
    'button',
    { type: 'button', class: 'underline justify-self-start' },
    'Find pickup points',
  );
  const pickupRow = el(
    'div',
    { class: 'grid gap-3' },
    labelled('Your area or address', near),
    findPoints,
    points,
  );
  const ask = async (body: Record<string, unknown>) => {
    const r = await fetch('/cart/shipping', {
      method: 'POST',
      headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
      body: JSON.stringify({ lines: readCart(), ...body }),
    }).catch(() => null);
    const json = r
      ? ((await r.json().catch(() => ({}))) as {
          rates?: { service: string; name: string; cents: number; eta: string | null }[];
          points?: { code: string; name: string; address: string }[];
          message?: string;
        })
      : {};
    if (!r || !r.ok)
      status.textContent = json.message ?? 'We couldn’t reach the courier. Please try again.';
    return r && r.ok ? json : null;
  };
  const choices = (
    box: HTMLElement,
    name: string,
    items: { key: string; label: string; pick: () => void }[],
  ) => {
    box.replaceChildren();
    for (const it of items) {
      const r = el('input', { type: 'radio', name: `${name}-${uid}`, value: it.key });
      r.addEventListener('change', () => {
        it.pick();
        redraw();
      });
      box.append(el('label', { class: 'flex items-center gap-2' }, r, it.label));
    }
  };
  getRates.addEventListener('click', () => {
    void ask({
      kind: 'rates',
      to: {
        street: to.street.value,
        suburb: to.suburb.value || null,
        city: to.city.value,
        postal_code: to.postal_code.value,
      },
    }).then((j) => {
      rate = null;
      const list = j?.rates ?? [];
      if (j)
        status.textContent = list.length
          ? `${list.length} courier options.`
          : 'No courier options for this address.';
      choices(
        rates,
        'rate',
        list.map((x) => ({
          key: x.service,
          label: `${x.name} — ${randOf(x.cents)}${x.eta ? ` (by ${x.eta})` : ''}`,
          pick: () => (rate = x),
        })),
      );
      redraw();
    });
  });
  findPoints.addEventListener('click', () => {
    void ask({ kind: 'points', near: near.value }).then((j) => {
      point = null;
      const list = j?.points ?? [];
      if (j)
        status.textContent = list.length
          ? `${list.length} pickup points near you.`
          : 'No pickup points found near there.';
      choices(
        points,
        'point',
        list.map((x) => ({
          key: x.code,
          label: `${x.name} — ${x.address}`,
          pick: () => (point = { code: x.code, name: x.name }),
        })),
      );
      redraw();
    });
  });
  way.addEventListener('change', () => redraw());
  const notes = input('notes', 'text');
  const consent = el('input', { type: 'checkbox', required: true });
  consent.id = id('consent');
  // 124.1: once they've given a name and a way to reach them, the cart is saved — reminders only if they agree.
  const remind = el('input', { type: 'checkbox', checked: true });
  remind.id = id('remind');
  let saveTimer: number | undefined;
  const saveCart = () => {
    window.clearTimeout(saveTimer);
    saveTimer = window.setTimeout(() => {
      if (name.value.trim() === '' || (phone.value.trim() === '' && email.value.trim() === ''))
        return;
      void fetch('/cart/save', {
        method: 'POST',
        headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
        body: JSON.stringify({
          token: cartToken(),
          lines: readCart(),
          name: name.value.trim(),
          phone: phone.value.trim() || null,
          email: email.value.trim() || null,
          remind: remind.checked,
          source: visitSource(),
        }),
      })
        .then((r) => (r.ok ? (r.json() as Promise<{ token: string }>) : null))
        .then((b) => b?.token && setCartToken(b.token))
        .catch(() => undefined);
    }, 800);
  };
  for (const f of [name, phone, email]) f.addEventListener('change', saveCart);
  remind.addEventListener('change', saveCart);
  const trap = el('input', { type: 'text', name: 'website', tabIndex: -1, autocomplete: 'off' });
  const trapWrap = el('div', { class: 'absolute -left-[9999px]' }, trap);
  trapWrap.setAttribute('aria-hidden', 'true');
  const place = el('button', { type: 'submit', class: button }, 'Place order');
  // A customer signed in to this business's portal can use their wallet (Sprint 13.6c). The pass proves who they are;
  // the usable amount is worked out on the items (delivery only adds to the total), so the server never refuses it as too much.
  const useWallet = el('input', { type: 'checkbox' });
  useWallet.id = id('use-wallet');
  const walletLabel = el('label', { htmlFor: useWallet.id }, '');
  const walletRow = el('div', { class: 'flex items-start gap-2' }, useWallet, walletLabel);
  walletRow.hidden = true;
  let wallet: { pass: string; cents: number } | null = null;
  // A coupon code (Sprint 15.3b): quoted by the same pricing the server uses; it comes off the goods, never delivery.
  const couponInput = el('input', { type: 'text', class: field, autocomplete: 'off' });
  couponInput.id = id('coupon');
  const couponApply = el('button', { type: 'button', class: 'underline' }, 'Apply');
  const couponMsg = el('p', { class: 'text-sm' });
  couponMsg.setAttribute('aria-live', 'polite'); // announced, without a second status region in the form
  const couponRow = el(
    'div',
    { class: 'grid gap-1' },
    el('label', { htmlFor: couponInput.id }, 'Coupon code (optional)'),
    el('div', { class: 'flex items-center gap-2' }, couponInput, couponApply),
    couponMsg,
  );
  let coupon: { code: string; cents: number } | null = null;
  try {
    couponInput.value =
      new URLSearchParams(location.search).get('coupon') ??
      sessionStorage.getItem('wurk-coupon') ??
      '';
  } catch {
    /* storage blocked */
  }
  const itemsCents = (data?.lines ?? []).reduce((sum, l) => sum + l.unit_cents * l.quantity, 0);
  void fetch(`/account/wallet-pass?total=${itemsCents}`, {
    headers: { Accept: 'application/json' },
    credentials: 'same-origin',
  })
    .then((r) =>
      r.ok
        ? (r.json() as Promise<{ signed_in: boolean; usable_cents?: number; pass?: string }>)
        : null,
    )
    .then((w) => {
      if (w?.signed_in && w.pass && (w.usable_cents ?? 0) > 0) {
        wallet = { pass: w.pass, cents: w.usable_cents ?? 0 };
        walletLabel.textContent = `Use ${randOf(wallet.cents)} from your wallet`;
        walletRow.hidden = false;
      }
    })
    .catch(() => undefined); // not signed in, or the portal isn't available: checkout as usual

  const payCard = el('input', { type: 'radio', name: `${uid}-pay`, value: 'card', checked: true });
  payCard.id = id('pay-card');
  const payEft = el('input', { type: 'radio', name: `${uid}-pay`, value: 'offline' });
  payEft.id = id('pay-eft');
  const pay = el(
    'fieldset',
    { class: 'grid gap-2' },
    el('legend', { class: 'font-medium' }, 'How you’ll pay'),
    el(
      'div',
      { class: 'flex items-start gap-2' },
      payCard,
      el('label', { htmlFor: payCard.id }, 'Card — pay now, securely'),
    ),
    el(
      'div',
      { class: 'flex items-start gap-2' },
      payEft,
      el('label', { htmlFor: payEft.id }, 'EFT or on collection — we’ll show you how'),
    ),
  );
  pay.hidden = !(s.card && s.offline); // a choice only when both are on
  const payment = () =>
    s.card && s.offline ? (payCard.checked ? 'card' : 'offline') : s.card ? 'card' : 'offline';
  const delivering = () => s.delivery && (!s.collection || deliver.input.checked);
  const redraw = () => {
    if (!data) return;
    const cur = data; // checked once; the handlers below use it
    list.replaceChildren();
    let subtotal = 0;
    for (const line of cur.lines) {
      subtotal += line.unit_cents * line.quantity;
      const q = el('input', {
        type: 'number',
        min: '1',
        max: String(Math.max(1, line.available)),
        value: String(line.quantity),
        class: `${field} max-w-24`,
      });
      q.id = id(`qty-${line.variant}`);
      const what = `${line.name}${line.label ? ` (${line.label})` : ''}`;
      q.addEventListener('change', () => {
        line.quantity = Math.min(Math.max(1, line.available), Math.max(1, Number(q.value) || 1));
        writeCart(cur.lines.map((l) => ({ variant: l.variant, quantity: l.quantity })));
        redraw();
      });
      const remove = el('button', { type: 'button', class: 'underline' }, 'Remove');
      remove.setAttribute('aria-label', `Remove ${what}`);
      remove.addEventListener('click', () => {
        cur.lines = cur.lines.filter((l) => l !== line);
        writeCart(cur.lines.map((l) => ({ variant: l.variant, quantity: l.quantity })));
        if (cur.lines.length === 0) empty();
        else redraw();
      });
      list.append(
        el(
          'li',
          {
            class:
              'flex flex-wrap items-end justify-between gap-3 border-b border-[var(--s-border)] pb-3',
          },
          el(
            'div',
            {},
            el('a', { href: `/shop/${line.slug}`, class: 'font-semibold underline' }, what),
            el(
              'p',
              { class: 'text-sm' },
              `${randOf(line.unit_cents)} each${line.available === 0 ? ' — sold out' : ''}`,
            ),
          ),
          el(
            'div',
            { class: 'flex items-end gap-3' },
            el('div', {}, el('label', { htmlFor: q.id, class: 'text-sm' }, 'Quantity'), q),
            remove,
          ),
        ),
      );
    }
    const mode = ways.length ? way.value : 'flat';
    const fee = !delivering()
      ? 0
      : mode === 'courier'
        ? (rate?.cents ?? 0)
        : mode === 'pickup'
          ? (c.pickup_rate_cents ?? 0)
          : s.delivery_fee_cents;
    wayRow.hidden = !delivering() || ways.length < 2;
    addressRow.hidden = !delivering() || mode !== 'flat';
    courierRow.hidden = !delivering() || mode !== 'courier';
    pickupRow.hidden = !delivering() || mode !== 'pickup';
    const off = coupon ? Math.min(coupon.cents, subtotal) : 0;
    totals.textContent = `Total ${randOf(subtotal + fee - off)} (incl. VAT${fee ? `, delivery ${randOf(fee)}` : ''}${off ? `, coupon −${randOf(off)}` : ''})`;
  };
  // Several branches: customers choose where to collect from; stock and prices follow the branch.
  const branchPick = el('select', { class: field });
  for (const b of s.branches ?? [])
    branchPick.append(
      el('option', { value: b.id }, b.address ? `${b.name} — ${b.address}` : b.name),
    );
  if (s.branch) branchPick.value = s.branch;
  branchPick.id = id('collect-from');
  const branchRow = el(
    'div',
    {},
    el('label', { htmlFor: branchPick.id, class: 'font-medium' }, 'Collect from'),
    branchPick,
  );
  const several = (s.branches ?? []).length > 1;
  const reprice = async () => {
    picked = {
      branch: delivering() ? null : several ? branchPick.value : null,
      fulfilment: delivering() ? 'delivery' : 'collection',
    };
    branchRow.hidden = !several || delivering();
    const fresh = await price();
    if (fresh && fresh.lines.length) data = fresh;
    redraw();
  };
  branchPick.addEventListener('change', () => void reprice());
  collect.input.addEventListener('change', () => void reprice());
  deliver.input.addEventListener('change', () => void reprice());
  // Sprint 134a: what they chose in the takeaway's “Delivery or collect?” box carries through to checkout.
  const pref = orderPref();
  if (pref.mode === 'collection' && s.collection) collect.input.checked = true;
  if (pref.mode === 'delivery' && s.delivery) deliver.input.checked = true;
  if (pref.address && !address.value) {
    address.value = pref.address;
    to.street.value ||= pref.address;
    near.value ||= pref.address;
  }
  branchRow.hidden = !several || delivering();

  const form = el(
    'form',
    { class: 'grid gap-4' },
    list,
    how,
    branchRow,
    pay,
    totals,
    labelled('Your name', name),
    labelled('Phone', phone),
    labelled('Email (for your receipt, optional)', email),
    wayRow,
    addressRow,
    courierRow,
    pickupRow,

    labelled('Notes (optional)', notes),
    el(
      'div',
      { class: 'flex items-start gap-2' },
      consent,
      el('label', { htmlFor: consent.id }, 'I agree to be contacted about my order.'),
    ),
    el(
      'div',
      { class: 'flex items-start gap-2' },
      remind,
      el(
        'label',
        { htmlFor: remind.id },
        'Remind me about my cart if I don’t finish (you can stop it any time).',
      ),
    ),
    trapWrap,
    couponRow,
    walletRow,
    place,
    status,
  );
  couponApply.addEventListener('click', async () => {
    const code = couponInput.value.trim();
    coupon = null;
    couponMsg.textContent = '';
    if (code !== '') {
      const r = await fetch('/cart/price', {
        method: 'POST',
        headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
        body: JSON.stringify({
          lines: readCart(),
          branch: picked.branch,
          fulfilment: picked.fulfilment,
          coupon: code,
          phone: phone.value || null,
        }),
      }).catch(() => null);
      const q =
        r && r.ok
          ? (
              (await r.json()) as {
                coupon: { ok: boolean; discount_cents: number; message: string | null } | null;
              }
            ).coupon
          : null;
      if (q && q.ok) {
        coupon = { code, cents: q.discount_cents };
        couponMsg.textContent = `Coupon applied: −${randOf(q.discount_cents)}`;
      } else {
        couponMsg.textContent =
          q?.message ?? 'We couldn’t check that code just now. Please try again.';
      }
    }
    redraw();
  });
  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    const mode = ways.length ? way.value : 'flat';
    if (delivering() && mode === 'courier' && !rate) {
      status.textContent = 'Please choose a courier option.';
      return;
    }
    if (delivering() && mode === 'pickup' && !point) {
      status.textContent = 'Please choose a pickup point.';
      return;
    }
    place.disabled = true;
    status.textContent = 'Placing your order…';
    const r = await fetch('/cart/checkout', {
      method: 'POST',
      headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
      body: JSON.stringify({
        lines: readCart(),
        name: name.value,
        phone: phone.value,
        email: email.value || null,
        fulfilment: delivering() ? 'delivery' : 'collection',
        branch: !delivering() && several ? branchPick.value : null,
        address: delivering() && mode === 'flat' ? address.value : null,
        shipping:
          !delivering() || mode === 'flat'
            ? null
            : mode === 'courier' && rate
              ? {
                  provider: 'bobgo',
                  service: rate.service,
                  to: {
                    street: to.street.value,
                    suburb: to.suburb.value || null,
                    city: to.city.value,
                    postal_code: to.postal_code.value,
                  },
                }
              : point
                ? { provider: 'pargo', pickup_point: point.code, pickup_point_name: point.name }
                : null,
        notes: notes.value || null,
        payment: payment(),
        wallet: useWallet.checked && wallet ? wallet : null,
        coupon: coupon?.code ?? null,
        consent: consent.checked ? '1' : null,
        cart: cartToken(),
        source: visitSource(),
        website: trap.value,
      }),
    }).catch(() => null);
    place.disabled = false;
    const body = r
      ? ((await r.json().catch(() => ({}))) as {
          order_url?: string;
          pay_url?: string;
          message?: string;
          errors?: Record<string, string[]>;
        })
      : {};
    if (r?.status === 201 && body.pay_url) {
      writeCart([]);
      status.textContent = 'Order placed. Taking you to pay…';
      window.location.assign(body.pay_url); // Yoco or PayFast; they bring the customer back to the order page
      return;
    }
    if (r?.status === 201 && body.order_url) {
      writeCart([]);
      status.textContent = 'Order placed. Taking you to your order…';
      window.location.assign(body.order_url);
      return;
    }
    status.textContent =
      body.message ??
      Object.values(body.errors ?? {})[0]?.[0] ??
      'Something went wrong. Please try again.';
    if (r?.status === 409) {
      data = await price(); // stock changed: show what's available now
      if (data && data.lines.length) redraw();
    }
  });
  root.replaceChildren(form);
  redraw();
}

/**
 * Map and directions (Sprint 20.2): the map loads only when the visitor taps for it, so a page costs no map data and
 * tells no map provider about the visit until then. Focus moves to the map, which has a title for screen readers.
 */
export function map(root: HTMLElement): void {
  const show = root.querySelector<HTMLButtonElement>('[data-map-show]');
  const query = (root.dataset.query ?? '').trim();
  if (!show || query === '') return;
  show.addEventListener('click', () => {
    const frame = document.createElement('iframe');
    frame.src = `https://www.google.com/maps?q=${encodeURIComponent(query)}&output=embed`;
    frame.title = `Map: ${query}`;
    frame.loading = 'lazy';
    frame.referrerPolicy = 'strict-origin-when-cross-origin';
    frame.className = 'size-full rounded-[var(--s-radius)] border-0';
    frame.tabIndex = 0;
    root.replaceChildren(frame);
    frame.focus();
  });
}

/**
 * Whether moving video should play by itself: never under "reduce motion", with Save-Data on, or on a slow
 * connection (Network Information API, where the browser has it). Otherwise the still poster is the page.
 */
export function videoAllowed(): boolean {
  if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return false;
  const connection = (
    navigator as Navigator & { connection?: { saveData?: boolean; effectiveType?: string } }
  ).connection;
  if (connection?.saveData) return false;
  return !['slow-2g', '2g', '3g'].includes(connection?.effectiveType ?? '');
}

/**
 * Video hero (Sprint 20.2): the server renders the poster; here the muted loop is added over it when allowed,
 * with a visible pause button (WCAG 2.2.2). No sound, ever; the video is decoration, so it's hidden from screen readers.
 */
export function heroVideo(root: HTMLElement): void {
  const src = root.dataset.src ?? '';
  const toggle = root.querySelector<HTMLButtonElement>('[data-video-toggle]');
  const poster = root.querySelector('img');
  if (src === '' || !toggle || !videoAllowed()) return;
  const video = document.createElement('video');
  video.muted = true;
  video.defaultMuted = true;
  video.loop = true;
  video.playsInline = true;
  video.autoplay = true;
  video.preload = 'auto';
  video.setAttribute('aria-hidden', 'true');
  video.className = 'absolute inset-0 size-full object-cover';
  if (poster?.currentSrc || poster?.src) video.poster = poster.currentSrc || poster.src;
  video.src = src;
  root.insertBefore(video, toggle);
  const label = () => {
    // The name says what the button does next (no aria-pressed as well: that would contradict it).
    toggle.textContent = video.paused ? 'Play the video' : 'Pause the video';
  };
  toggle.hidden = false;
  toggle.addEventListener('click', () => {
    if (video.paused) void video.play().catch(() => undefined);
    else video.pause();
  });
  video.addEventListener('play', label);
  video.addEventListener('pause', label);
  // A browser that refuses to autoplay leaves the poster and offers "Play the video".
  void video.play()?.catch(() => label());
  label();
}

/** Video section (Sprint 20.2): tapping the poster plays the video in place, with sound and the browser's controls. */
export function videoPlay(root: HTMLElement): void {
  const src = root.dataset.src ?? '';
  const start = root.querySelector<HTMLAnchorElement>('[data-video-play]');
  if (src === '' || !start) return;
  start.addEventListener('click', (event) => {
    event.preventDefault();
    const poster = start.querySelector('img');
    const video = document.createElement('video');
    video.src = src;
    video.controls = true;
    video.playsInline = true;
    video.autoplay = true;
    video.preload = 'auto';
    if (poster?.currentSrc || poster?.src) video.poster = poster.currentSrc || poster.src;
    video.className = 'size-full bg-black object-contain';
    video.setAttribute('aria-label', root.dataset.name ?? 'Video');
    video.tabIndex = 0;
    root.replaceChildren(video);
    video.focus();
    void video.play()?.catch(() => undefined);
  });
}

/**
 * Gallery photos open full screen (Sprint 43), mirroring the Gallery block's Lightbox: a modal viewer with previous,
 * next and close buttons, arrow keys and Escape; focus returns to the photo that opened it.
 */
export function lightbox(root: HTMLElement): void {
  const links = [...root.querySelectorAll<HTMLAnchorElement>('[data-lb-item]')];
  if (links.length === 0) return;
  links.forEach((link, start) =>
    link.addEventListener('click', (event) => {
      event.preventDefault();
      let index = start;
      const box = document.createElement('div');
      box.setAttribute('role', 'dialog');
      box.setAttribute('aria-modal', 'true');
      box.className = 's-lightbox fixed inset-0 z-50 grid place-items-center bg-black/90 p-4';
      const img = document.createElement('img');
      img.className = 'max-h-[86vh] max-w-full rounded-[var(--s-radius)] object-contain';
      const caption = document.createElement('p');
      caption.className = 'absolute inset-x-4 bottom-4 text-center text-sm text-white/80';
      const button = (label: string, text: string, cls: string, onClick: () => void) => {
        const b = document.createElement('button');
        b.type = 'button';
        b.className = `s-lb-btn absolute ${cls}`;
        b.setAttribute('aria-label', label);
        b.textContent = text;
        b.addEventListener('click', onClick);
        return b;
      };
      const show = () => {
        const link = links[index];
        if (!link) return;
        const photo = link.querySelector('img');
        img.src = link.href;
        img.alt = photo?.alt ?? '';
        caption.textContent = photo?.alt ?? '';
        box.setAttribute('aria-label', `Photo ${index + 1} of ${links.length}`);
      };
      const close = () => {
        document.removeEventListener('keydown', onKey);
        box.remove();
        links[index]?.focus();
      };
      const move = (by: number) => {
        index = (index + by + links.length) % links.length;
        show();
      };
      const onKey = (e: KeyboardEvent) => {
        if (e.key === 'Escape') close();
        if (e.key === 'ArrowRight') move(1);
        if (e.key === 'ArrowLeft') move(-1);
      };
      const closeButton = button('Close', '✕', 'top-4 right-4', close);
      box.append(img, caption, closeButton);
      if (links.length > 1) {
        box.append(
          button('Previous photo', '←', 'top-1/2 left-3 -translate-y-1/2', () => move(-1)),
          button('Next photo', '→', 'top-1/2 right-3 -translate-y-1/2', () => move(1)),
        );
      }
      box.addEventListener('click', (e) => e.target === box && close());
      document.addEventListener('keydown', onKey);
      show();
      (root.closest('.wurk-site') ?? document.body).append(box);
      closeButton.focus();
    }),
  );
}

/**
 * Sprint 46: the guesthouse's booking bar opens the enquiry page as ?arrive=…&leave=…&guests=…. Fill the form's date
 * questions in order and, if the message is still empty, write the stay into it — the guest only adds their name.
 */
export function prefill(root: HTMLElement, search: string = location.search): void {
  const q = new URLSearchParams(search);
  const arrive = q.get('arrive') ?? '';
  const leave = q.get('leave') ?? '';
  const guests = q.get('guests') ?? '';
  // Sprint 47: the event caterer's “Planning a …” links choose the occasion (?service=Wedding).
  const service = q.get('service') ?? '';
  const select = root.querySelector<HTMLSelectElement>('select[name="service"]');
  const match =
    select && [...select.options].find((o) => o.value.toLowerCase() === service.toLowerCase());
  if (select && match) select.value = match.value;
  // Sprint 56: the estate agent's property search (?deal=Buy&area=Fourways&beds=3%2B&budget=R2.5m).
  const deal = q.get('deal') ?? '';
  if (/^(buy|rent)$/i.test(deal)) {
    const want =
      select && [...select.options].find((o) => o.value.toLowerCase() === deal.toLowerCase());
    if (select && want) select.value = want.value;
    const area = (q.get('area') ?? '').trim().slice(0, 60);
    const beds = q.get('beds') ?? '';
    const budget = q.get('budget') ?? '';
    const note = root.querySelector<HTMLTextAreaElement>('textarea[name="message"]');
    if (note && !note.value) {
      const parts = [
        /^\d\+?$/.test(beds) ? `${beds} bedrooms` : '',
        /^R[\d.,]+m?\+?( a month)?$/.test(budget) ? `up to ${budget}` : '',
      ].filter(Boolean);
      note.value =
        `I’m looking to ${deal.toLowerCase()}${area ? ` in ${area}` : ''}` +
        (parts.length ? `: ${parts.join(', ')}.` : '.');
    }
  }
  // Sprint 133a: “Book this room” on a room card (?room=Garden%20Room) chooses the room, or notes it in the message.
  const room = (q.get('room') ?? '').trim().slice(0, 60);
  if (room) {
    const pick =
      select && [...select.options].find((o) => o.value.toLowerCase() === room.toLowerCase());
    const note = root.querySelector<HTMLTextAreaElement>('textarea[name="message"]');
    if (select && pick) select.value = pick.value;
    else if (note && !note.value && !arrive && !leave && !guests)
      note.value = `We’d like the ${room}.`;
  }
  // Sprint 134a: the solar savings calculator's “Get my exact quote” (?bill=2500) notes the bill in the message.
  const bill = q.get('bill') ?? '';
  if (/^\d{3,6}$/.test(bill)) {
    const note = root.querySelector<HTMLTextAreaElement>('textarea[name="message"]');
    if (note && !note.value)
      note.value = `My electricity bill is about ${rands(Number(bill))} a month.`;
  }
  // Sprint 143: the instant estimate's “Send me this quote” (?est=…) puts the choice and the estimate in the message.
  const est = (q.get('est') ?? '').trim().slice(0, 300);
  if (est) {
    const note = root.querySelector<HTMLTextAreaElement>('textarea[name="message"]');
    if (note && !note.value) note.value = est;
  }
  if (!arrive && !leave && !guests) return;
  const iso = /^\d{4}-\d{2}-\d{2}$/;
  const dates = [...root.querySelectorAll<HTMLInputElement>('input[type="date"]')];
  [arrive, leave].forEach((d, i) => {
    if (iso.test(d) && dates[i] && !dates[i].value) dates[i].value = d;
  });
  const message = root.querySelector<HTMLTextAreaElement>('textarea[name="message"]');
  if (message && !message.value) {
    const parts = [
      iso.test(arrive) ? `arriving ${arrive}` : '',
      iso.test(leave) ? `leaving ${leave}` : '',
      /^\d\+?$/.test(guests) ? `${guests} ${guests === '1' ? 'guest' : 'guests'}` : '',
    ].filter(Boolean);
    if (parts.length)
      message.value = `We’d like to stay${room && !(select && [...select.options].some((o) => o.value.toLowerCase() === room.toLowerCase())) ? ` in the ${room}` : ''}: ${parts.join(', ')}.`;
  }
}

/**
 * Sprint 117.1: a shop page's category filters — a tap shows only that category's products (its sub-categories too);
 * "All" shows everything again. Without JavaScript every product simply shows.
 */
export function productFilter(root: HTMLElement, search: string = location.search): void {
  const buttons = [...root.querySelectorAll<HTMLButtonElement>('button[data-filter]')];
  const items = [...root.querySelectorAll<HTMLElement>('li[data-cats]')];
  for (const b of buttons) {
    b.addEventListener('click', () => {
      const f = b.dataset.filter ?? '';
      buttons.forEach((x) => x.setAttribute('aria-pressed', String(x === b)));
      items.forEach((li) => {
        li.hidden = f !== '' && !(li.dataset.cats ?? '').split('|').includes(f);
      });
    });
  }
  // Sprint 133c: a link can open a group (?service=Burgers); a menu opens on its first section (data-start).
  const wanted = (new URLSearchParams(search).get('service') ?? '').trim().toLowerCase();
  const pick =
    (wanted && buttons.find((b) => (b.dataset.filter ?? '').toLowerCase() === wanted)) ||
    (root.dataset.start !== undefined
      ? buttons.find((b) => b.dataset.filter === root.dataset.start)
      : undefined);
  pick?.click();
}

const WEEK = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];

/**
 * Sprint 121.3: whether the business is open now, from its opening hours (Monday first), in its own time zone.
 * Returns the line to show, or '' when the hours can't be read.
 */
export function openNowLine(
  hours: { opens: string; closes: string }[],
  tz: string,
  now: Date = new Date(),
): string {
  let day: number, minutes: number;
  try {
    const parts = new Intl.DateTimeFormat('en-GB', {
      timeZone: tz,
      weekday: 'long',
      hour: '2-digit',
      minute: '2-digit',
      hourCycle: 'h23',
    }).formatToParts(now);
    const get = (t: string) => parts.find((x) => x.type === t)?.value ?? '';
    day = WEEK.indexOf(get('weekday'));
    minutes = Number(get('hour')) * 60 + Number(get('minute'));
  } catch {
    return '';
  }
  const mins = (t: string) =>
    /^\d{1,2}:\d{2}$/.test(t) ? Number(t.split(':')[0]) * 60 + Number(t.split(':')[1]) : null;
  if (day < 0 || hours.length !== 7) return '';
  const today = hours[day];
  const o = today ? mins(today.opens) : null;
  const c = today ? mins(today.closes) : null;
  if (today && o !== null && c !== null && minutes >= o && minutes < c)
    return `Open now · closes ${today.closes}`;
  if (today && o !== null && minutes < o) return `Closed now · opens today at ${today.opens}`;
  for (let i = 1; i <= 7; i++) {
    const d = (day + i) % 7;
    const h = hours[d];
    if (h && mins(h.opens) !== null && mins(h.closes) !== null) {
      return `Closed now · opens ${i === 1 ? 'tomorrow' : WEEK[d]} at ${h.opens}`;
    }
  }
  return '';
}

function openNow(root: HTMLElement): void {
  try {
    const hours = JSON.parse(root.dataset.hours ?? '[]') as { opens: string; closes: string }[];
    root.textContent = openNowLine(hours, root.dataset.tz ?? 'Africa/Johannesburg');
  } catch {
    root.textContent = '';
  }
}

/** Sprint 134a: the solar savings calculator — the bill slider updates the estimate and the quote button. */
function savings(root: HTMLElement): void {
  const range = root.querySelector<HTMLInputElement>('[data-sv-range]');
  if (!range) return;
  const p = {
    rate: root.dataset.rate ?? '',
    sunHours: root.dataset.sun ?? '',
    costPerKw: root.dataset.cost ?? '',
  };
  const set = (sel: string, text: string) => {
    const n = root.querySelector<HTMLElement>(sel);
    if (n) n.textContent = text;
  };
  const rand = rands;
  // The button's own link (a preview rewrites it), without the bill it was drawn with.
  const base = (
    root.querySelector<HTMLAnchorElement>('[data-sv-cta]')?.getAttribute('href') ??
    root.dataset.href ??
    '#quote'
  )
    .replace(/([?&])bill=\d+&?/, '$1')
    .replace(/[?&](#|$)/, '$1');
  const update = () => {
    const bill = Number(range.value);
    const e = savingsEstimate(bill, p);
    set('[data-sv-bill]', bill >= SAVINGS_MAX ? `${rand(bill)}+` : rand(bill));
    set('[data-sv-kw]', `${e.kw} kW`);
    set('[data-sv-panels]', String(e.panels));
    set('[data-sv-amount]', `${rand(e.low)}–${rand(e.high)}`);
    if (e.payback !== null)
      set('[data-sv-payback]', `Pays for itself in about ${e.payback.toFixed(1)} years`);
    const cta = root.querySelector<HTMLAnchorElement>('[data-sv-cta]');
    if (cta) cta.setAttribute('href', quoteHref(base, bill));
  };
  range.addEventListener('input', update);
  update();
}

/** Sprint 143: the instant estimate — the choice updates the price range and the quote button's message. */
function estimate(root: HTMLElement): void {
  const parse = (v: string | undefined): EstimateItem[] => {
    try {
      return (JSON.parse(v ?? '[]') as [string, number][]).map(([name, price]) => ({
        name,
        price,
      }));
    } catch {
      return [];
    }
  };
  const items = parse(root.dataset.items);
  const extras = parse(root.dataset.extras);
  const unit = root.dataset.unit ?? '';
  const base = (
    root.querySelector<HTMLAnchorElement>('[data-es-cta]')?.getAttribute('href') ??
    root.dataset.href ??
    '#quote'
  )
    .replace(/([?&])est=[^&#]*&?/, '$1')
    .replace(/[?&](#|$)/, '$1');
  const update = () => {
    const service = Number(
      root.querySelector<HTMLInputElement>('[data-es-service]:checked')?.value ?? 0,
    );
    const qty = Number(root.querySelector<HTMLInputElement>('[data-es-qty]')?.value ?? 1);
    const picked = [...root.querySelectorAll<HTMLInputElement>('[data-es-extra]:checked')].map(
      (x) => Number(x.value),
    );
    const choice = { service, qty, extras: picked };
    const r = estimateRange(items, extras, choice);
    const amount = root.querySelector<HTMLElement>('[data-es-amount]');
    if (amount) amount.textContent = `${rands(r.low)}–${rands(r.high)}`;
    root
      .querySelector<HTMLAnchorElement>('[data-es-cta]')
      ?.setAttribute('href', estimateHref(base, estimateSummary(items, extras, choice, unit)));
  };
  root.addEventListener('input', update);
  root.addEventListener('change', update);
  update();
}

const ISLANDS: Record<string, (root: HTMLElement) => void> = {
  savings,
  estimate,
  'open-now': openNow,
  'product-filter': (root) => productFilter(root),
  prefill: (root) => prefill(root),
  lightbox,
  'before-after': beforeAfter,
  map,
  'hero-video': heroVideo,
  'video-play': videoPlay,
  slideshow,
  promotion,
  booking: (root) => void booking(root),
  'add-to-cart': addToCart,
  'cart-count': cartCount,
  'product-gallery': productGallery,
  share,
  'recently-viewed': recentlyViewed,
  checkout: (root) => void checkout(root),
};

/** One island by name (a template preview starts only those that work without a live business behind them). */
export function startIsland(root: HTMLElement): void {
  ISLANDS[root.dataset.island ?? '']?.(root);
}

export function startIslands(scope: ParentNode = document): void {
  if (scope === document && typeof location !== 'undefined') orderPref(); // 134a: remember the order box's choice
  scope
    .querySelectorAll<HTMLElement>('[data-island]')
    .forEach((root) => ISLANDS[root.dataset.island ?? '']?.(root));
}

/**
 * The phone's floating booking button (the Header's `.s-dock`) is fixed over the foot of the screen. When the keyboard
 * moves to a control the browser scrolls only just into view, it can land under that button, hidden (WCAG 2.4.11,
 * focus not obscured; scroll-padding doesn't apply to keyboard focus). So when a control gets focus behind the
 * button, the page moves up until it sits clear above it.
 */
export function keepFocusClearOfDock(doc: Document = document): void {
  const clear = (target: EventTarget | null) => {
    const dock = doc.querySelector<HTMLElement>('.s-dock');
    if (
      !(target instanceof HTMLElement) ||
      dock === null ||
      target === dock ||
      dock.contains(target)
    )
      return;
    const d = dock.getBoundingClientRect();
    if (d.height === 0) return; // hidden: wider screens have no floating button
    const r = target.getBoundingClientRect();
    if (r.height > 0 && r.bottom > d.top - 8 && r.top < d.bottom) {
      doc.defaultView?.scrollBy({ top: r.bottom - d.top + 16, behavior: 'instant' });
    }
  };
  doc.addEventListener('focusin', (event) => {
    clear(event.target);
    // The browser may still scroll the control into view after the event: check once more when it has.
    requestAnimationFrame(() => clear(doc.activeElement));
  });
}

if (typeof document !== 'undefined' && !(window as { __noAutoIslands?: boolean }).__noAutoIslands) {
  startIslands();
  keepFocusClearOfDock();
  dockAfterFirstScreen();
  countVisit(); // 124.5: where this visit came from, once (selling businesses only)
}
