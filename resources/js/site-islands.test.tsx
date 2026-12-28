// @vitest-environment jsdom
import { renderToString } from 'react-dom/server';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { BLOCKS } from '@modules/Website/resources/js/site/registry';
import { SiteRenderer } from '@modules/Website/resources/js/site/SiteRenderer';
import type { Branding, ContentDocument } from '@modules/Website/resources/js/site/types';

(window as { __noAutoIslands?: boolean }).__noAutoIslands = true;
const { addFromLink, keepFocusClearOfDock, orderPref, prefill, productFilter, startIslands } =
  await import('./site-islands');

const branding: Branding = {
  primary: '#9D174D',
  secondary: null,
  font_pairing: 'classic',
  corners: 'soft',
  logo: null,
  favicon: null,
};
/** Exactly what a published page carries: server-rendered HTML, no React running. */
function publish(type: string, props: Record<string, unknown>) {
  const def = BLOCKS[type]!;
  const blocks: ContentDocument['blocks'] = [
    { id: 'b1', type, version: def.version, props: { ...def.defaults, ...props } },
  ];
  document.body.innerHTML = renderToString(
    <SiteRenderer
      document={{ schema: 1, blocks }}
      branding={branding}
      site={{ businessName: 'Glow Salon', editing: false, menus: { header: [], footer: [] } }}
    />,
  );
  startIslands(document);
}
const photos = [1, 2, 3].map((n) => ({
  src: `/storage/sites/t/p${n}-1600.webp`,
  alt: `Photo ${n}`,
}));

beforeEach(() => {
  vi.useRealTimers();
  window.matchMedia = ((q: string) => ({
    matches: false,
    media: q,
    addEventListener() {},
    removeEventListener() {},
  })) as never;
  HTMLElement.prototype.scrollTo = vi.fn();
});

describe('islands on published pages', () => {
  it('before & after: the slider moves the comparison', () => {
    publish('BeforeAfter', {
      layout: 'slider',
      items: [
        { before: '/b-1600.webp', beforeAlt: 'Before', after: '/a-1600.webp', afterAlt: 'After' },
      ],
    });
    const range = document.querySelector<HTMLInputElement>('[data-ba-range]')!;
    range.value = '20';
    range.dispatchEvent(new Event('input'));
    // jsdom 31 serialises zero lengths as "0px"; both mean the same clip.
    expect(
      document
        .querySelector<HTMLElement>('[data-ba-clip]')!
        .style.clipPath.replace(/\b0px\b/g, '0'),
    ).toBe('inset(0 80% 0 0)');
    expect(document.querySelector<HTMLElement>('[data-ba-line]')!.style.left).toBe('20%');
  });

  it('slideshow: dots and arrows move and mark the photo; pause swaps label and icon; autoplay advances', () => {
    vi.useFakeTimers();
    publish('Hero', { layout: 'slideshow', images: photos, autoplay: true });
    const dots = [...document.querySelectorAll<HTMLButtonElement>('[data-hs-dot]')];
    expect(dots).toHaveLength(3);

    dots[2]!.click();
    expect(dots[2]!.getAttribute('aria-current')).toBe('true');
    document.querySelector<HTMLButtonElement>('[data-hs-next]')!.click(); // wraps round
    expect(dots[0]!.getAttribute('aria-current')).toBe('true');

    vi.advanceTimersByTime(7000);
    expect(dots[1]!.getAttribute('aria-current')).toBe('true');

    const pause = document.querySelector<HTMLButtonElement>('[data-hs-pause]')!;
    expect(pause.hidden).toBe(false); // visible whenever the slideshow moves (WCAG 2.2.2)
    pause.click();
    expect(pause.getAttribute('aria-label')).toBe('Play slideshow');
    expect(pause.querySelector('[data-hs-icon="pause"]')!.classList.contains('hidden')).toBe(true);
    vi.advanceTimersByTime(14000);
    expect(dots[1]!.getAttribute('aria-current')).toBe('true'); // paused: no movement
  });

  it('slideshow: never autoplays for visitors who ask for reduced motion', () => {
    vi.useFakeTimers();
    window.matchMedia = ((q: string) => ({
      matches: q.includes('reduce'),
      media: q,
      addEventListener() {},
      removeEventListener() {},
    })) as never;
    publish('Hero', { layout: 'slideshow', images: photos, autoplay: true });
    vi.advanceTimersByTime(21000);
    expect(document.querySelector('[data-hs-dot="0"]')!.getAttribute('aria-current')).toBe('true');
    expect(document.querySelector<HTMLButtonElement>('[data-hs-pause]')?.hidden ?? true).toBe(true);
  });

  it('promotion: close removes the banner', () => {
    publish('PromotionBanner', {});
    document.querySelector<HTMLButtonElement>('[data-promo-close]')!.click();
    expect(document.querySelector('[data-island="promotion"]')).toBeNull();
  });
});

describe('booking island', () => {
  const services = {
    services: [
      {
        id: 's1',
        name: 'Knotless braids',
        duration: 60,
        price_cents: 45000,
        members: [{ id: 'm1', name: 'Zanele' }],
      },
    ],
  };
  const times = {
    times: [
      { starts_at: '2027-05-03T07:00:00+00:00', label: '09:00' },
      { starts_at: '2027-05-03T08:00:00+00:00', label: '10:00' },
    ],
  };
  const respond = (status: number, body: unknown) =>
    Promise.resolve(
      new Response(JSON.stringify(body), {
        status,
        headers: { 'Content-Type': 'application/json' },
      }),
    );
  const mount = () => {
    document.body.innerHTML =
      '<div data-island="booking" data-api="/book"><p data-booking-fallback>Call or message us to book. <a href="/contact">Contact us</a></p></div>';
    startIslands(document);
  };
  const settle = () =>
    new Promise((r) => setTimeout(r, 0)).then(() => new Promise((r) => setTimeout(r, 0)));

  it('shows "Ask for a time" when there are no times to book yet (129)', async () => {
    vi.stubGlobal(
      'fetch',
      vi.fn(() => respond(200, { services: [] })),
    );
    document.body.innerHTML =
      '<div data-island="booking" data-api="/book"><p data-booking-fallback>Call us</p><form data-booking-ask hidden aria-label="Ask for a time"></form></div>';
    startIslands(document);
    await settle();
    expect(document.querySelector('[data-booking-ask]')!.hasAttribute('hidden')).toBe(false);
  });

  it('books: service → time → details → confirmation (focused)', async () => {
    const fetchMock = vi.fn((url: string, init?: RequestInit) => {
      if (url.startsWith('/account/wallet-pass')) return respond(200, { signed_in: false });
      if (url === '/book/services') return respond(200, services);
      if (url.startsWith('/book/times')) return respond(200, times);
      return respond(201, {
        booked: true,
        service: 'Knotless braids',
        when: 'Monday 3 May, 09:00',
        sent: JSON.parse(String(init?.body)),
      });
    });
    vi.stubGlobal('fetch', fetchMock);
    mount();
    await settle();
    expect(document.querySelector('[data-booking-fallback]')).toBeNull();
    const group = document.querySelector('[role="group"][aria-label="Free times"]')!;
    expect([...group.querySelectorAll('button')].map((b) => b.textContent)).toEqual([
      '09:00',
      '10:00',
    ]);
    (group.querySelector('button') as HTMLButtonElement).click();
    expect(group.querySelector('button')!.getAttribute('aria-pressed')).toBe('true');

    const byLabel = (text: string) =>
      document.getElementById(
        [...document.querySelectorAll('label')].find((l) => l.textContent === text)!.htmlFor,
      ) as HTMLInputElement;
    byLabel('Your name').value = 'Sipho';
    byLabel('Phone').value = '082 555 0101';
    byLabel('I agree to be contacted about my booking.').checked = true; // by its label, as a person would
    document.querySelector('form')!.dispatchEvent(new Event('submit', { cancelable: true }));
    await settle();

    const sent = JSON.parse(String(fetchMock.mock.calls.at(-1)![1]!.body));
    expect(sent).toMatchObject({
      service: 's1',
      starts_at: '2027-05-03T07:00:00+00:00',
      name: 'Sipho',
      consent: '1',
      website: '',
    });
    expect(document.querySelector('h3')!.textContent).toBe('You’re booked');
    expect(document.activeElement?.textContent).toContain('Monday 3 May, 09:00');
    vi.unstubAllGlobals();
  });

  it('offers a signed-in customer their wallet, and sends it with the booking when ticked', async () => {
    const fetchMock = vi.fn((url: string, init?: RequestInit) => {
      if (url.startsWith('/account/wallet-pass'))
        return respond(200, { signed_in: true, usable_cents: 3000, pass: 'p1' });
      if (url === '/book/services') return respond(200, services);
      if (url.startsWith('/book/times')) return respond(200, times);
      return respond(201, {
        booked: true,
        service: 'Knotless braids',
        when: 'Monday 3 May, 09:00',
        sent: JSON.parse(String(init?.body)),
      });
    });
    vi.stubGlobal('fetch', fetchMock);
    mount();
    await settle();
    await settle();
    const group = document.querySelector('[role="group"][aria-label="Free times"]')!;
    (group.querySelector('button') as HTMLButtonElement).click();
    const label = [...document.querySelectorAll('label')].find(
      (l) => l.textContent === 'Use up to R30.00 from your wallet',
    );
    expect(label).toBeDefined();
    const byLabel = (text: string) =>
      document.getElementById(
        [...document.querySelectorAll('label')].find((l) => l.textContent === text)!.htmlFor,
      ) as HTMLInputElement;
    byLabel('Your name').value = 'Sipho';
    byLabel('Phone').value = '082 555 0101';
    byLabel('I agree to be contacted about my booking.').checked = true;
    byLabel('Use up to R30.00 from your wallet').checked = true;
    document.querySelector('form')!.dispatchEvent(new Event('submit', { cancelable: true }));
    await settle();
    const sent = JSON.parse(
      String(
        fetchMock.mock.calls
          .filter((c) => (c[1] as RequestInit | undefined)?.method === 'POST')
          .at(-1)![1]!.body,
      ),
    );
    expect(sent.wallet).toEqual({ pass: 'p1', cents: 3000 });
    vi.unstubAllGlobals();
  });

  it('says so when the time was just taken, and shows what is still free', async () => {
    let timesCalls = 0;
    vi.stubGlobal(
      'fetch',
      vi.fn((url: string) => {
        if (url === '/book/services') return respond(200, services);
        if (url.startsWith('/book/times')) return (timesCalls++, respond(200, times));
        return respond(409, {
          message: 'Sorry — that time has just been taken. Please choose another.',
        });
      }),
    );
    mount();
    await settle();
    (document.querySelector('[aria-label="Free times"] button') as HTMLButtonElement).click();
    document.querySelector('form')!.dispatchEvent(new Event('submit', { cancelable: true }));
    await settle();
    expect(document.querySelector('[role="status"]')!.textContent).toMatch(
      /free times|just been taken/,
    );
    expect(timesCalls).toBe(2); // refreshed after the refusal
    vi.unstubAllGlobals();
  });

  it('lets the client choose online when the service allows either, and notes online-only services', async () => {
    const two = {
      services: [
        {
          id: 's1',
          name: 'Coaching',
          duration: 60,
          price_cents: 0,
          location: 'either',
          members: [{ id: 'm1', name: 'Thandi' }],
        },
        {
          id: 's2',
          name: 'Video check-in',
          duration: 30,
          price_cents: 0,
          location: 'online',
          members: [{ id: 'm1', name: 'Thandi' }],
        },
      ],
    };
    const fetchMock = vi.fn<(url: string, init?: RequestInit) => Promise<Response>>((url) => {
      if (url === '/book/services') return respond(200, two);
      if (url.startsWith('/book/times')) return respond(200, times);
      return respond(201, { booked: true, service: 'Coaching', when: 'Monday 3 May, 09:00' });
    });
    vi.stubGlobal('fetch', fetchMock);
    mount();
    await settle();
    const where = document.querySelector('fieldset') as HTMLFieldSetElement;
    const note = [...document.querySelectorAll('p')].find((p) =>
      p.textContent?.startsWith('This is an online appointment'),
    )!;
    expect(where.hidden).toBe(false);
    expect(note.hidden).toBe(true);
    const labelled = (text: string) =>
      document.getElementById(
        [...document.querySelectorAll('label')].find((l) => l.textContent === text)!.htmlFor,
      ) as HTMLInputElement;
    expect(labelled('In person').checked).toBe(true); // in person unless the client chooses online
    labelled('Online (video call)').click();

    (
      document.querySelector('[role="group"][aria-label="Free times"] button') as HTMLButtonElement
    ).click();
    labelled('Your name').value = 'Sipho';
    labelled('Phone').value = '082 555 0101';
    (document.querySelector('input[type="checkbox"]') as HTMLInputElement).checked = true;
    document.querySelector('form')!.dispatchEvent(new Event('submit', { cancelable: true }));
    await settle();
    expect(JSON.parse(String(fetchMock.mock.calls.at(-1)![1]!.body))).toMatchObject({
      service: 's1',
      online: true,
    });

    mount();
    await settle();
    const select = [...document.querySelectorAll('select')][0] as HTMLSelectElement;
    select.value = 's2';
    select.dispatchEvent(new Event('change'));
    expect((document.querySelector('fieldset') as HTMLFieldSetElement).hidden).toBe(true);
    expect(
      [...document.querySelectorAll('p')].find((p) =>
        p.textContent?.startsWith('This is an online appointment'),
      )!.hidden,
    ).toBe(false);
    vi.unstubAllGlobals();
  });

  it('keeps the “call or message us” fallback when booking isn’t available', async () => {
    vi.stubGlobal(
      'fetch',
      vi.fn(() => respond(404, {})),
    );
    mount();
    await settle();
    expect(document.querySelector('[data-booking-fallback]')).not.toBeNull();
    vi.unstubAllGlobals();
  });
});

describe('checkout island', () => {
  const respond = (status: number, body: unknown) =>
    Promise.resolve(
      new Response(JSON.stringify(body), {
        status,
        headers: { 'Content-Type': 'application/json' },
      }),
    );
  const settle = () =>
    new Promise((r) => setTimeout(r, 0)).then(() => new Promise((r) => setTimeout(r, 0)));
  const priced = (card: boolean, offline: boolean) => ({
    lines: [
      {
        variant: 'v1',
        name: 'Linen dress',
        label: 'M',
        slug: 'linen-dress',
        unit_cents: 89900,
        quantity: 1,
        available: 5,
      },
    ],
    subtotal_cents: 89900,
    checkout: {
      available: true,
      card,
      offline,
      collection: true,
      collection_address: '12 Demo St',
      delivery: false,
      delivery_fee_cents: 0,
      delivery_note: null,
    },
  });
  const mount = () => {
    localStorage.setItem('wurk-cart', JSON.stringify([{ variant: 'v1', quantity: 1 }]));
    document.body.innerHTML = '<div data-island="checkout"><p>Your cart is empty.</p></div>';
    startIslands(document);
  };
  const legend = () =>
    [...document.querySelectorAll('legend')]
      .find((l) => l.textContent === 'How you’ll pay')
      ?.closest('fieldset') as HTMLFieldSetElement;
  const fill = () => {
    const byLabel = (text: string) =>
      document.getElementById(
        [...document.querySelectorAll('label')].find((l) => l.textContent === text)!.htmlFor,
      ) as HTMLInputElement;
    byLabel('Your name').value = 'Sipho';
    byLabel('Phone').value = '082 555 0101';
    byLabel('I agree to be contacted about my order.').checked = true;
    document.querySelector('form')!.dispatchEvent(new Event('submit', { cancelable: true }));
  };

  it('offers card or EFT when both are on, and sends a card order to the provider', async () => {
    const fetchMock = vi.fn<(url: string, init?: RequestInit) => Promise<Response>>((url) =>
      url === '/cart/price'
        ? respond(200, priced(true, true))
        : respond(201, {
            placed: true,
            pay_url: 'https://c.yoco.com/checkout/ch_9',
            order_url: '/order/x',
          }),
    );
    vi.stubGlobal('fetch', fetchMock);
    mount();
    await settle();
    expect(legend().hidden).toBe(false);
    fill();
    await settle();
    expect(JSON.parse(String(fetchMock.mock.calls.at(-1)![1]!.body))).toMatchObject({
      payment: 'card',
      fulfilment: 'collection',
    });
    expect(document.querySelector('[role="status"]')!.textContent).toBe(
      'Order placed. Taking you to pay…',
    );
    expect(localStorage.getItem('wurk-cart')).toBeNull();
    vi.unstubAllGlobals();
  });

  it('hides the choice when only EFT is on, and orders by EFT', async () => {
    const fetchMock = vi.fn<(url: string, init?: RequestInit) => Promise<Response>>((url) =>
      url === '/cart/price'
        ? respond(200, priced(false, true))
        : respond(201, { placed: true, order_url: '/order/x' }),
    );
    vi.stubGlobal('fetch', fetchMock);
    mount();
    await settle();
    expect(legend().hidden).toBe(true);
    fill();
    await settle();
    expect(JSON.parse(String(fetchMock.mock.calls.at(-1)![1]!.body))).toMatchObject({
      payment: 'offline',
    });
    vi.unstubAllGlobals();
  });
});

describe('class sign-up at a health practice', () => {
  const respond = (status: number, body: unknown) =>
    Promise.resolve(
      new Response(JSON.stringify(body), {
        status,
        headers: { 'Content-Type': 'application/json' },
      }),
    );
  const settle = () =>
    new Promise((r) => setTimeout(r, 0)).then(() => new Promise((r) => setTimeout(r, 0)));

  it('asks for video-consultation consent only once an online class is chosen, and sends it', async () => {
    const fetchMock = vi.fn<(url: string, init?: RequestInit) => Promise<Response>>((url, init) =>
      init?.method === 'POST'
        ? respond(201, {
            booked: true,
            service: 'Class: Group therapy',
            when: 'Monday 3 May, 18:00',
            manage_url: '/c/x',
          })
        : respond(200, {
            health: { consent: 'I agree to a consultation by video.', version: 'v1' },
            classes: [
              {
                id: 'c1',
                title: 'Group therapy',
                online: true,
                when: 'Mon 3 May, 18:00',
                minutes: 60,
                price_cents: 0,
                places_left: 4,
                registration: 'HPCSA PS0012345',
              },
              {
                id: 'c2',
                title: 'Walk-in clinic',
                online: false,
                when: 'Tue 4 May, 09:00',
                minutes: 60,
                price_cents: 0,
                places_left: 4,
                registration: null,
              },
            ],
          }),
    );
    vi.stubGlobal('fetch', fetchMock);
    document.body.innerHTML = '<div data-island="booking" data-mode="classes"><p>Call us</p></div>';
    startIslands(document);
    await settle();
    const box = () =>
      document.getElementById(
        [...document.querySelectorAll('label')].find(
          (l) => l.textContent === 'I agree to a consultation by video.',
        )!.htmlFor,
      ) as HTMLInputElement;
    expect(box().closest('div')!.hidden).toBe(true); // nothing chosen yet

    const [online, inPerson] = [
      ...document.querySelectorAll('[aria-label="Upcoming classes"] button'),
    ] as [HTMLButtonElement, HTMLButtonElement];
    expect(online.textContent).toContain('HPCSA PS0012345');
    inPerson.click();
    expect(box().closest('div')!.hidden).toBe(true); // in person: no video consent
    online.click();
    expect(box().closest('div')!.hidden).toBe(false);
    expect(box().required).toBe(true);

    box().checked = true;
    const byLabel = (text: string) =>
      document.getElementById(
        [...document.querySelectorAll('label')].find((l) => l.textContent === text)!.htmlFor,
      ) as HTMLInputElement;
    byLabel('Your name').value = 'Sipho';
    byLabel('Phone').value = '082 555 0101';
    byLabel('I agree to be contacted about my class.').checked = true;
    document.querySelector('form')!.dispatchEvent(new Event('submit', { cancelable: true }));
    await settle();
    expect(JSON.parse(String(fetchMock.mock.calls.at(-1)![1]!.body))).toMatchObject({
      health_consent: true,
      consent: '1',
    });
    vi.unstubAllGlobals();
  });
});

describe('booking widget with several branches', () => {
  const respond = (status: number, body: unknown) =>
    Promise.resolve(
      new Response(JSON.stringify(body), {
        status,
        headers: { 'Content-Type': 'application/json' },
      }),
    );
  const settle = () =>
    new Promise((r) => setTimeout(r, 0)).then(() => new Promise((r) => setTimeout(r, 0)));

  it('asks which branch first, then shows that branch’s services, prices and times', async () => {
    const fetchMock = vi.fn<(url: string, init?: RequestInit) => Promise<Response>>((url) =>
      url.startsWith('/book/services')
        ? respond(200, {
            timezone: 'Africa/Johannesburg',
            branches: [
              { id: 'b-main', name: 'Main', address: '1 Vilakazi St' },
              { id: 'b-sandton', name: 'Sandton', address: '12 Rivonia Rd' },
            ],
            services: [
              {
                id: 's-braids',
                name: 'Braids',
                duration: 60,
                price_cents: 45000,
                members: [],
                at: [
                  { branch: 'b-main', price_cents: 45000 },
                  { branch: 'b-sandton', price_cents: 50000 },
                ],
              },
              {
                id: 's-colour',
                name: 'Colour',
                duration: 90,
                price_cents: 60000,
                members: [],
                at: [{ branch: 'b-main', price_cents: 60000 }],
              },
            ],
          })
        : respond(200, { date: '2027-05-04', times: [] }),
    );
    vi.stubGlobal('fetch', fetchMock);
    document.body.innerHTML = '<div data-island="booking" data-api="/book"><p>Call us</p></div>';
    startIslands(document);
    await settle();
    const select = (label: string) =>
      document.getElementById(
        [...document.querySelectorAll('label')].find((l) => l.textContent === label)!.htmlFor,
      ) as HTMLSelectElement;
    const options = () => [...select('Service').options].map((o) => o.textContent);

    expect([...select('Branch').options].map((o) => o.textContent)).toEqual([
      'Main — 1 Vilakazi St',
      'Sandton — 12 Rivonia Rd',
    ]);
    expect(options()).toEqual(['Braids (60 min, R450)', 'Colour (90 min, R600)']);
    select('Branch').value = 'b-sandton';
    select('Branch').dispatchEvent(new Event('change'));
    await settle();
    expect(options()).toEqual(['Braids (60 min, R500)']); // Colour isn't offered in Sandton
    // The latest times request carries the branch (changing branch also refreshes the wallet option).
    expect(
      String(fetchMock.mock.calls.filter((c) => String(c[0]).startsWith('/book/times')).at(-1)![0]),
    ).toContain('branch=b-sandton');
    vi.unstubAllGlobals();
  });
});

describe('checkout with several branches', () => {
  const respond = (status: number, body: unknown) =>
    Promise.resolve(
      new Response(JSON.stringify(body), {
        status,
        headers: { 'Content-Type': 'application/json' },
      }),
    );
  const settle = () =>
    new Promise((r) => setTimeout(r, 0)).then(() => new Promise((r) => setTimeout(r, 0)));

  it('asks where to collect from, re-prices for that branch, and orders there', async () => {
    const priced = (branch: string, unit: number) => ({
      lines: [
        {
          variant: 'v1',
          name: 'Kasi T-shirt',
          label: null,
          slug: 'kasi-t-shirt',
          unit_cents: unit,
          quantity: 1,
          available: 3,
        },
      ],
      subtotal_cents: unit,
      checkout: {
        available: true,
        card: false,
        offline: true,
        collection: true,
        collection_address: null,
        delivery: false,
        delivery_fee_cents: 0,
        delivery_note: null,
        branches: [
          { id: 'b-main', name: 'Main', address: '1 Vilakazi St' },
          { id: 'b-sandton', name: 'Sandton', address: '12 Rivonia Rd' },
        ],
        branch,
      },
    });
    const fetchMock = vi.fn<(url: string, init?: RequestInit) => Promise<Response>>((url, init) => {
      if (url !== '/cart/price') return respond(201, { placed: true, order_url: '/order/x' });
      const branch = (JSON.parse(String(init?.body)) as { branch: string | null }).branch;
      return respond(
        200,
        branch === 'b-sandton' ? priced('b-sandton', 27000) : priced('b-main', 25000),
      );
    });
    vi.stubGlobal('fetch', fetchMock);
    localStorage.setItem('wurk-cart', JSON.stringify([{ variant: 'v1', quantity: 1 }]));
    document.body.innerHTML = '<div data-island="checkout"><p>Your cart is empty.</p></div>';
    startIslands(document);
    await settle();
    const byLabel = <T extends HTMLElement>(text: string) =>
      document.getElementById(
        [...document.querySelectorAll('label')].find((l) => l.textContent === text)!.htmlFor,
      ) as T;
    const pick = byLabel<HTMLSelectElement>('Collect from');
    expect([...pick.options].map((o) => o.textContent)).toEqual([
      'Main — 1 Vilakazi St',
      'Sandton — 12 Rivonia Rd',
    ]);

    pick.value = 'b-sandton';
    pick.dispatchEvent(new Event('change'));
    await settle();
    expect(document.body.textContent).toContain('Total R270.00');

    byLabel<HTMLInputElement>('Your name').value = 'Sipho';
    byLabel<HTMLInputElement>('Phone').value = '082 555 0101';
    byLabel<HTMLInputElement>('I agree to be contacted about my order.').checked = true;
    document.querySelector('form')!.dispatchEvent(new Event('submit', { cancelable: true }));
    await settle();
    expect(JSON.parse(String(fetchMock.mock.calls.at(-1)![1]!.body))).toMatchObject({
      branch: 'b-sandton',
      fulfilment: 'collection',
    });
    vi.unstubAllGlobals();
  });
});

describe('checkout with couriers', () => {
  const respond = (status: number, body: unknown) =>
    Promise.resolve(
      new Response(JSON.stringify(body), {
        status,
        headers: { 'Content-Type': 'application/json' },
      }),
    );
  const settle = () =>
    new Promise((r) => setTimeout(r, 0)).then(() => new Promise((r) => setTimeout(r, 0)));

  it('gets live courier prices for an address, adds the chosen one to the total, and orders with it', async () => {
    const fetchMock = vi.fn<(url: string, init?: RequestInit) => Promise<Response>>((url) => {
      if (url === '/cart/price')
        return respond(200, {
          lines: [
            {
              variant: 'v1',
              name: 'Kasi T-shirt',
              label: null,
              slug: 'kasi-t-shirt',
              unit_cents: 25000,
              quantity: 1,
              available: 3,
            },
          ],
          subtotal_cents: 25000,
          checkout: {
            available: true,
            card: false,
            offline: true,
            collection: false,
            collection_address: null,
            delivery: true,
            flat_delivery: false,
            delivery_fee_cents: 0,
            delivery_note: null,
            couriers: { courier: true, pickup_points: true, pickup_rate_cents: 6000 },
          },
        });
      if (url === '/cart/shipping')
        return respond(200, {
          rates: [{ service: 'ECO', name: 'Economy', cents: 9950, eta: null }],
        });
      return respond(201, { placed: true, order_url: '/order/x' });
    });
    vi.stubGlobal('fetch', fetchMock);
    localStorage.setItem('wurk-cart', JSON.stringify([{ variant: 'v1', quantity: 1 }]));
    document.body.innerHTML = '<div data-island="checkout"><p>Your cart is empty.</p></div>';
    startIslands(document);
    await settle();
    const byLabel = <T extends HTMLElement>(text: string) =>
      document.getElementById(
        [...document.querySelectorAll('label')].find((l) => l.textContent === text)!.htmlFor,
      ) as T;
    const way = byLabel<HTMLSelectElement>('How should we deliver?');
    expect([...way.options].map((o) => o.textContent)).toEqual([
      'Courier (live prices)',
      'Pargo pickup point — R60.00',
    ]);

    way.value = 'pickup';
    way.dispatchEvent(new Event('change'));
    byLabel<HTMLInputElement>('Your name').value = 'Sipho';
    byLabel<HTMLInputElement>('Phone').value = '082 555 0101';
    byLabel<HTMLInputElement>('I agree to be contacted about my order.').checked = true;
    document.querySelector('form')!.dispatchEvent(new Event('submit', { cancelable: true }));
    expect(document.body.textContent).toContain('Please choose a pickup point.');

    way.value = 'courier';
    way.dispatchEvent(new Event('change'));
    byLabel<HTMLInputElement>('Street address').value = '1 Vilakazi St';
    byLabel<HTMLInputElement>('City or town').value = 'Soweto';
    byLabel<HTMLInputElement>('Postal code').value = '1804';
    [...document.querySelectorAll('button')]
      .find((b) => b.textContent === 'Get courier prices')!
      .click();
    await settle();
    const eco = document.querySelector<HTMLInputElement>(
      '[role="radiogroup"][aria-label="Courier options"] input',
    )!;
    eco.checked = true;
    eco.dispatchEvent(new Event('change'));
    expect(document.body.textContent).toContain('Total R349.50');

    document.querySelector('form')!.dispatchEvent(new Event('submit', { cancelable: true }));
    await settle();
    expect(JSON.parse(String(fetchMock.mock.calls.at(-1)![1]!.body))).toMatchObject({
      fulfilment: 'delivery',
      address: null,
      shipping: {
        provider: 'bobgo',
        service: 'ECO',
        to: { street: '1 Vilakazi St', city: 'Soweto', postal_code: '1804' },
      },
    });
    vi.unstubAllGlobals();
  });
});

describe('cart links from the AI receptionist', () => {
  beforeEach(() => localStorage.clear());

  it('adds the linked items to the cart once, keeping what was there, and ignores junk', () => {
    localStorage.setItem(
      'wurk-cart',
      JSON.stringify([{ variant: '01JAAAAAAAAAAAAAAAAAAAAAAA', quantity: 1 }]),
    );
    window.history.replaceState(
      null,
      '',
      '/cart?add=01JBBBBBBBBBBBBBBBBBBBBBBB:2,01JAAAAAAAAAAAAAAAAAAAAAAA:3,<script>:1',
    );
    expect(addFromLink()).toBe(2);
    expect(JSON.parse(localStorage.getItem('wurk-cart')!)).toEqual([
      { variant: '01JAAAAAAAAAAAAAAAAAAAAAAA', quantity: 3 },
      { variant: '01JBBBBBBBBBBBBBBBBBBBBBBB', quantity: 2 },
    ]);
    expect(window.location.search).toBe(''); // a reload doesn't add them again
    expect(addFromLink()).toBe(0);
  });
});

describe('map (Sprint 20.2)', () => {
  it('loads the map only when the visitor taps, and moves focus to it', async () => {
    const { map } = await import('./site-islands');
    document.body.innerHTML =
      '<div data-island="map" data-query="12 Vilakazi St, Soweto"><button data-map-show>Show the map</button></div>';
    const root = document.querySelector<HTMLElement>('[data-island="map"]')!;
    map(root);
    expect(document.querySelector('iframe')).toBeNull();
    root.querySelector<HTMLButtonElement>('[data-map-show]')!.click();
    const frame = document.querySelector('iframe')!;
    expect(frame.src).toBe(
      'https://www.google.com/maps?q=12%20Vilakazi%20St%2C%20Soweto&output=embed',
    );
    expect(frame.title).toBe('Map: 12 Vilakazi St, Soweto');
    expect(document.activeElement).toBe(frame);
  });
});

describe('videos (Sprint 20.2)', () => {
  const heroVideo = {
    layout: 'video',
    video: { src: '/storage/sites/01T/clip.mp4', poster: '/storage/sites/01T/clip-1280.webp' },
  };
  const setConnection = (c: { saveData?: boolean; effectiveType?: string } | undefined) =>
    Object.defineProperty(navigator, 'connection', { value: c, configurable: true });
  beforeEach(() => {
    setConnection(undefined);
    HTMLMediaElement.prototype.play = vi.fn(() => Promise.resolve());
    HTMLMediaElement.prototype.pause = vi.fn();
  });

  it('adds a muted, looping, silent-to-screen-readers video over the poster, with a pause button', () => {
    const def = BLOCKS.Hero!;
    const html = renderToString(
      <SiteRenderer
        document={{
          schema: 1,
          blocks: [
            {
              id: 'h',
              type: 'Hero',
              version: def.version,
              props: { ...def.defaults, ...heroVideo },
            },
          ],
        }}
        branding={branding}
        site={{ businessName: 'Glow Salon', editing: false, menus: { header: [], footer: [] } }}
      />,
    );
    expect(html).not.toContain('<video'); // the published HTML is the poster only
    expect(html).toMatch(/<button[^>]*data-video-toggle="true"[^>]*hidden=""/);
    publish('Hero', heroVideo); // islands start
    const video = document.querySelector('video')!;
    expect(video.src).toContain('/storage/sites/01T/clip.mp4');
    expect(video.muted && video.loop && video.playsInline).toBe(true);
    expect(video.getAttribute('aria-hidden')).toBe('true');
    const toggle = document.querySelector<HTMLButtonElement>('[data-video-toggle]')!;
    expect(toggle.hidden).toBe(false);
    expect(video.play).toHaveBeenCalled();
    // The browser starts it (jsdom doesn't play media).
    Object.defineProperty(video, 'paused', { value: false, configurable: true });
    video.dispatchEvent(new Event('play'));
    expect(toggle.textContent).toBe('Pause the video');
    toggle.click();
    expect(video.pause).toHaveBeenCalled();
    Object.defineProperty(video, 'paused', { value: true, configurable: true });
    video.dispatchEvent(new Event('pause'));
    expect(toggle.textContent).toBe('Play the video');
  });

  it.each([
    [
      'reduce motion',
      () => {
        window.matchMedia = ((q: string) => ({
          matches: q.includes('reduce'),
          media: q,
          addEventListener() {},
          removeEventListener() {},
        })) as never;
      },
    ],
    ['Save-Data', () => setConnection({ saveData: true })],
    ['a slow connection', () => setConnection({ effectiveType: '3g' })],
  ])('keeps the still poster under %s', (_, arrange) => {
    arrange();
    publish('Hero', heroVideo);
    expect(document.querySelector('video')).toBeNull();
    expect(document.querySelector<HTMLButtonElement>('[data-video-toggle]')!.hidden).toBe(true);
    expect(document.querySelector('img')!.getAttribute('src')).toBe(
      '/storage/sites/01T/clip-1280.webp',
    );
  });

  it('falls back to the first photo, then to text, when a video hero has no video', () => {
    publish('Hero', { layout: 'video', images: [{ src: '/a-1280.webp', alt: 'The salon' }] });
    expect(document.querySelector('img')!.getAttribute('alt')).toBe('The salon');
    publish('Hero', { layout: 'video' });
    expect(document.querySelector('img')).toBeNull();
    expect(document.querySelector('h1')).not.toBeNull();
  });

  it('plays a Video section only when tapped, with controls, and links to the file without JavaScript', () => {
    publish('Video', {
      video: { src: '/storage/sites/01T/tour.mp4', poster: '/storage/sites/01T/tour-1280.webp' },
      description: 'A walk through the salon',
    });
    const link = document.querySelector<HTMLAnchorElement>('[data-video-play]')!;
    expect(link.getAttribute('href')).toBe('/storage/sites/01T/tour.mp4');
    expect(link.getAttribute('aria-label')).toBe('Play: A walk through the salon');
    expect(document.querySelector('video')).toBeNull(); // islands started: still nothing until tapped
    link.click();
    const video = document.querySelector('video')!;
    expect(video.controls).toBe(true);
    expect(video.muted).toBe(false);
    expect(video.getAttribute('aria-label')).toBe('A walk through the salon');
    expect(document.activeElement).toBe(video);
  });
});

describe('prefill (Sprint 46: the guesthouse booking bar)', () => {
  it('fills the date questions in order and writes the stay into an empty message', () => {
    document.body.innerHTML = `<form><input type="date"><input type="date"><textarea name="message"></textarea></form>`;
    const form = document.querySelector('form') as HTMLElement;
    prefill(form, '?arrive=2026-12-20&leave=2026-12-23&guests=2');
    const [a, b] = [...form.querySelectorAll('input')];
    expect(a?.value).toBe('2026-12-20');
    expect(b?.value).toBe('2026-12-23');
    expect(form.querySelector('textarea')?.value).toBe(
      'We’d like to stay: arriving 2026-12-20, leaving 2026-12-23, 2 guests.',
    );
  });

  it('ignores anything that is not a date or a guest count, and never overwrites what the guest typed', () => {
    document.body.innerHTML = `<form><input type="date"><textarea name="message">Hello</textarea></form>`;
    const form = document.querySelector('form') as HTMLElement;
    prefill(form, '?arrive=<script>&guests=lots');
    expect(form.querySelector('input')?.value).toBe('');
    expect(form.querySelector('textarea')?.value).toBe('Hello');
  });
});

describe('prefill (Sprint 133a: “Book this room”)', () => {
  it('chooses the room when the form lists it, and otherwise names it in the message', () => {
    document.body.innerHTML = `<form><select name="service"><option value="">Choose</option><option value="Garden Room">Garden Room</option></select><textarea name="message"></textarea></form>`;
    const form = document.querySelector('form') as HTMLElement;
    prefill(form, '?room=Garden%20Room');
    expect(form.querySelector('select')?.value).toBe('Garden Room');
    expect(form.querySelector('textarea')?.value).toBe('');

    document.body.innerHTML = `<form><input type="date"><input type="date"><textarea name="message"></textarea></form>`;
    const other = document.querySelector('form') as HTMLElement;
    prefill(other, '?room=River%20Suite');
    expect(other.querySelector('textarea')?.value).toBe('We’d like the River Suite.');
  });
});

describe('Sprint 134a: the solar calculator and the takeaway order box', () => {
  it('notes the bill from “Get my exact quote” in an empty message', () => {
    document.body.innerHTML = `<form><textarea name="message"></textarea></form>`;
    const form = document.querySelector('form') as HTMLElement;
    prefill(form, '?bill=2500');
    expect(form.querySelector('textarea')?.value).toBe(
      'My electricity bill is about R2 500 a month.',
    );
    document.body.innerHTML = `<form><textarea name="message">Hi</textarea></form>`;
    prefill(document.querySelector('form') as HTMLElement, '?bill=<b>');
    expect(document.querySelector('textarea')?.value).toBe('Hi');
  });

  it('remembers delivery or collect and the address for checkout, for this visit', () => {
    sessionStorage.clear();
    expect(orderPref('')).toEqual({});
    expect(orderPref('?mode=delivery&address=12%20Broadway')).toEqual({
      mode: 'delivery',
      address: '12 Broadway',
    });
    expect(orderPref('')).toEqual({ mode: 'delivery', address: '12 Broadway' }); // later pages: from this visit
    expect(orderPref('?mode=teleport')).toEqual({ mode: 'delivery', address: '12 Broadway' });
  });

  it('updates the savings estimate and the quote link as the bill slides', () => {
    document.body.innerHTML = `<div data-island="savings" data-rate="3.40" data-sun="5" data-cost=""><input data-sv-range type="range" min="500" max="10000" value="2500"><output data-sv-bill></output><span data-sv-kw></span><span data-sv-panels></span><span data-sv-amount></span><a data-sv-cta href="/assessment?bill=2500"></a></div>`;
    startIslands();
    const range = document.querySelector('input') as HTMLInputElement;
    range.value = '6000';
    range.dispatchEvent(new Event('input'));
    expect(document.querySelector('[data-sv-bill]')?.textContent).toBe('R6 000');
    expect(document.querySelector('[data-sv-kw]')?.textContent).toBe('10.5 kW');
    expect(document.querySelector('[data-sv-amount]')?.textContent).toBe('R3 600–R4 800');
    expect(document.querySelector('a')?.getAttribute('href')).toBe('/assessment?bill=6000');
  });
});

describe('productFilter (Sprint 133c: menus and price tabs)', () => {
  const page = (start = '') =>
    `<div data-island="product-filter"${start ? ` data-start="${start}"` : ''}><button data-filter="">All</button><button data-filter="Burgers">Burgers</button><button data-filter="Wraps">Wraps</button><ul><li data-cats="Burgers">A</li><li data-cats="Wraps">B</li></ul></div>`;

  it('opens the group a link asks for', () => {
    document.body.innerHTML = page();
    productFilter(document.querySelector('div') as HTMLElement, '?service=wraps');
    const [a, b] = [...document.querySelectorAll('li')];
    expect(a?.hidden).toBe(true);
    expect(b?.hidden).toBe(false);
  });

  it('opens a menu on its first section, and shows everything without a start', () => {
    document.body.innerHTML = page('Burgers');
    productFilter(document.querySelector('div') as HTMLElement, '');
    expect([...document.querySelectorAll('li')].map((li) => li.hidden)).toEqual([false, true]);
    document.body.innerHTML = page();
    productFilter(document.querySelector('div') as HTMLElement, '?service=pizza');
    expect([...document.querySelectorAll('li')].map((li) => li.hidden)).toEqual([false, false]);
  });
});

describe('prefill (Sprint 47: the event caterer’s occasions)', () => {
  it('chooses the occasion in the service list, ignoring case, and leaves it alone when nothing matches', () => {
    document.body.innerHTML = `<form><select name="service"><option>Corporate</option><option>Wedding</option></select></form>`;
    const form = document.querySelector('form') as HTMLElement;
    prefill(form, '?service=wedding');
    expect(form.querySelector('select')?.value).toBe('Wedding');
    prefill(form, '?service=Funeral');
    expect(form.querySelector('select')?.value).toBe('Wedding');
  });
});

describe('focus near the phone’s floating booking button', () => {
  const box = (top: number, height: number) =>
    ({
      top,
      bottom: top + height,
      height,
      left: 16,
      right: 377,
      width: 361,
      x: 16,
      y: top,
      toJSON: () => ({}),
    }) as DOMRect;

  it('moves the page up when a focused control lands behind the button, and leaves others alone', () => {
    document.body.innerHTML =
      '<a id="cta" href="#">Book a free call</a><a id="top" href="#">Fees</a><a class="s-dock" href="#">Book a free call</a>';
    const dock = document.querySelector<HTMLElement>('.s-dock')!;
    dock.getBoundingClientRect = () => box(771, 52);
    document.getElementById('cta')!.getBoundingClientRect = () => box(760, 48);
    document.getElementById('top')!.getBoundingClientRect = () => box(300, 48);
    const scrollBy = vi.fn();
    window.scrollBy = scrollBy as unknown as typeof window.scrollBy;
    keepFocusClearOfDock(document);

    document.getElementById('top')!.focus();
    dock.focus();
    expect(scrollBy).not.toHaveBeenCalled();

    document.getElementById('cta')!.focus();
    expect(scrollBy).toHaveBeenCalledWith({ top: 760 + 48 - 771 + 16, behavior: 'instant' });
  });
});

describe('prefill (Sprint 56: the estate agent’s property search)', () => {
  it('chooses buy or rent and writes the search into an empty message', () => {
    document.body.innerHTML = `<form><select name="service"><option>Buy</option><option>Rent</option><option>Sell</option></select><textarea name="message"></textarea></form>`;
    const form = document.querySelector('form') as HTMLElement;
    prefill(form, '?deal=Rent&area=Fourways&beds=2%2B&budget=R20%2C000+a+month');
    expect(form.querySelector('select')?.value).toBe('Rent');
    expect(form.querySelector('textarea')?.value).toBe(
      'I’m looking to rent in Fourways: 2+ bedrooms, up to R20,000 a month.',
    );
  });

  it('leaves out anything that is not a bedroom count or a listed price, and never overwrites the message', () => {
    document.body.innerHTML = `<form><select name="service"><option>Buy</option></select><textarea name="message"></textarea></form>`;
    const form = document.querySelector('form') as HTMLElement;
    prefill(form, '?deal=buy&beds=lots&budget=<b>');
    expect(form.querySelector('textarea')?.value).toBe('I’m looking to buy.');
    prefill(form, '?deal=buy&area=Sandton');
    expect(form.querySelector('textarea')?.value).toBe('I’m looking to buy.');
  });
});

describe('the phone booking button (Dec 2026)', () => {
  it('waits until the visitor scrolls past the first screen, and is out of reach meanwhile', async () => {
    const { dockAfterFirstScreen } = await import('./site-dock');
    document.body.innerHTML =
      '<a class="s-dock" href="#">Book now</a><div style="height:5000px"></div>';
    Object.defineProperty(document.documentElement, 'scrollHeight', {
      configurable: true,
      value: 5000,
    });
    Object.defineProperty(window, 'innerHeight', { configurable: true, value: 800 });
    Object.defineProperty(window, 'scrollY', { configurable: true, writable: true, value: 0 });
    dockAfterFirstScreen();
    const dock = document.querySelector<HTMLElement>('.s-dock')!;
    expect(dock.hasAttribute('data-away')).toBe(true);
    expect(dock.inert).toBe(true);
    (window as { scrollY: number }).scrollY = 600;
    window.dispatchEvent(new Event('scroll'));
    expect(dock.hasAttribute('data-away')).toBe(false);
    expect(dock.inert).toBe(false);
  });
});
