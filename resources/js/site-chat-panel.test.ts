import { afterEach, describe, expect, it, vi } from 'vitest';
import { matchAnswer, openChat, prefill } from './site-chat-panel';

const keywords = [
  { words: ['price', 'cost', 'how much'], answer: 'Braids: R450', link: null },
  { words: ['park', 'parking'], answer: 'Free parking behind us.', link: null },
  {
    words: ['where', 'address'],
    answer: 'You’ll find us at 1 Vilakazi St.',
    link: { kind: 'map', href: 'https://maps.example' },
  },
];

describe('matching', () => {
  it('finds the answer with the most matching words, ignoring case and punctuation', () => {
    expect(matchAnswer('How much does it COST?', keywords)?.answer).toBe('Braids: R450');
    expect(matchAnswer('where can I park', keywords)?.answer).toBe('Free parking behind us.');
    expect(matchAnswer('where is your address?', keywords)?.answer).toBe(
      'You’ll find us at 1 Vilakazi St.',
    );
    expect(matchAnswer('do you do weddings', keywords)).toBeNull();
    expect(matchAnswer('parking', [{ words: ['par'], answer: 'x', link: null }])).toBeNull(); // whole words only
  });

  it('sends "where’s my car" to Track my job, not to the address (Sprint 107)', () => {
    const track = { words: ['my car', 'where s my', 'track'], answer: 'Track it', link: null };
    expect(matchAnswer('Where’s my car?', [...keywords, track])?.answer).toBe('Track it');
  });
});

describe('the chat panel', () => {
  afterEach(() => vi.unstubAllGlobals());
  const respond = (body: unknown, status = 200) =>
    Promise.resolve(
      new Response(JSON.stringify(body), {
        status,
        headers: { 'Content-Type': 'application/json' },
      }),
    );
  const settle = () =>
    new Promise((r) => setTimeout(r, 0)).then(() => new Promise((r) => setTimeout(r, 0)));

  it('answers buttons and typed questions on the device, closes with Escape, and hands off with the conversation', async () => {
    const fetchMock = vi.fn<(url: string, init?: RequestInit) => Promise<Response>>((url) => {
      if (url === '/chat')
        return respond({
          greeting: 'Hi! How can we help?',
          fallback: 'Not sure — talk to someone?',
          buttons: [{ label: 'Prices', answer: 'Braids: R450', link: null }],
          keywords,
          reply: 'We’ll get back to you as soon as we can.',
        });
      if (url === '/chat/handoff')
        return respond({ ok: true, reply: 'Thanks — we’ll get back to you as soon as we can.' });
      return respond({ ok: true });
    });
    vi.stubGlobal('fetch', fetchMock);
    document.body.innerHTML = '<button data-chat-open aria-label="Chat with us">Chat</button>';
    const opener = document.querySelector<HTMLButtonElement>('[data-chat-open]')!;
    await openChat(opener);
    const dialog = document.querySelector('[role="dialog"]')!;
    expect(dialog.getAttribute('aria-labelledby')).toBe('wurk-chat-title');
    const log = () => document.querySelector('[role="log"]')!.textContent;
    expect(log()).toContain('Hi! How can we help?');
    prefill('Hi, I’d like to ask about the Braids kit.'); // "Ask about this product" (Sprint 107)
    expect(
      document.querySelector<HTMLInputElement>('input[aria-label="Type your question"]')!.value,
    ).toBe('Hi, I’d like to ask about the Braids kit.');

    [...document.querySelectorAll('button')].find((b) => b.textContent === 'Prices')!.click();
    expect(log()).toContain('Braids: R450');
    expect(JSON.parse(String(fetchMock.mock.calls.at(-1)![1]!.body))).toEqual({ label: 'Prices' }); // anonymous: just the button

    const input = document.querySelector<HTMLInputElement>(
      'input[aria-label="Type your question"]',
    )!;
    const ask = input.form!;
    input.value = 'Where can I park?';
    ask.dispatchEvent(new Event('submit', { cancelable: true }));
    input.value = 'do you do weddings';
    ask.dispatchEvent(new Event('submit', { cancelable: true }));
    expect(log()).toContain('Free parking behind us.');
    expect(log()).toContain('Not sure — talk to someone?');
    expect(fetchMock.mock.calls.filter(([u]) => u === '/chat/handoff')).toHaveLength(0); // typing isn't sent anywhere

    const talk = [...document.querySelectorAll('button')].find(
      (b) => b.textContent === 'Talk to someone',
    )!;
    talk.click();
    expect(talk.style.display).toBe('none'); // Sprint 113: it steps aside while the form is open
    const form = document.querySelector<HTMLFormElement>(
      'form[aria-label="Ask someone to get back to you"]',
    )!;
    // Sprint 107: inside the scrolling conversation, so it can't squash the panel or push the header out.
    expect(form.closest('[role="log"]')).not.toBeNull();
    (form.elements.namedItem('name') as HTMLInputElement).value = 'Sipho';
    (form.elements.namedItem('phone') as HTMLInputElement).value = '082 555 0101';
    (form.elements.namedItem('consent') as HTMLInputElement).checked = true;
    form.dispatchEvent(new Event('submit', { cancelable: true }));
    await settle();
    const sent = JSON.parse(
      String(fetchMock.mock.calls.find(([u]) => u === '/chat/handoff')![1]!.body),
    ) as { name: string; transcript: { from: string; text: string }[] };
    expect(sent.name).toBe('Sipho');
    expect(sent.transcript.map((l) => l.text)).toEqual([
      'Hi! How can we help?',
      'Prices',
      'Braids: R450',
      'Where can I park?',
      'Free parking behind us.',
      'do you do weddings',
      'Not sure — talk to someone?',
    ]);
    expect(log()).toContain('Thanks — we’ll get back to you as soon as we can.');
    expect(document.activeElement).toBe(input); // focus stays inside the chat after the form goes

    dialog.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape', bubbles: true }));
    expect((dialog as HTMLElement).hidden).toBe(true);
    expect(document.activeElement).toBe(opener);
  });
});

describe('the chat panel with the AI receptionist', () => {
  afterEach(() => {
    vi.unstubAllGlobals();
    sessionStorage.clear();
    localStorage.clear();
  });
  const respond = (body: unknown, status = 200) =>
    Promise.resolve(
      new Response(JSON.stringify(body), {
        status,
        headers: { 'Content-Type': 'application/json' },
      }),
    );
  const settle = () =>
    new Promise((r) => setTimeout(r, 0)).then(() => new Promise((r) => setTimeout(r, 0)));
  const config = {
    greeting: 'Hi!',
    fallback: 'Not sure — talk to someone?',
    buttons: [],
    keywords,
    reply: 'We’ll get back to you.',
    ai: {
      greeting: 'Hi! I’m the salon’s AI assistant.',
      notice: 'You’re chatting with an AI assistant.',
    },
  };
  const fresh = async () => {
    vi.resetModules();
    document.body.innerHTML = '<button data-chat-open>Chat</button>';
    const m = await import('./site-chat-panel');
    await m.openChat(document.querySelector<HTMLButtonElement>('[data-chat-open]')!);
    const input = document.querySelector<HTMLInputElement>(
      'input[aria-label="Type your question"]',
    )!;
    const ask = (text: string) => {
      input.value = text;
      input.form!.dispatchEvent(new Event('submit', { cancelable: true }));
    };
    return { ask, log: () => document.querySelector('[role="log"]')!.textContent ?? '' };
  };

  it('tells the visitor it’s an AI, shows its reply with a booking card, and keeps the conversation across pages', async () => {
    const replies: unknown[] = [
      { conversation: 'C'.repeat(26), mode: 'ai', reply: 'Monday 09:00 is free.', cards: [] },
      {
        conversation: 'C'.repeat(26),
        mode: 'ai',
        reply: 'You’re booked!',
        cards: [
          {
            type: 'booking',
            service: 'Knotless braids',
            when: 'Monday 3 May, 09:00',
            price: 'R450.00',
            action: { label: 'Change or cancel', url: 'https://glow.example/book/manage/1' },
          },
          { service: 'Evil', action: { label: 'Click', url: 'javascript:alert(1)' } },
        ],
      },
    ];
    const fetchMock = vi.fn<(url: string, init?: RequestInit) => Promise<Response>>((url) =>
      url === '/chat' ? respond(config) : respond(replies.shift()),
    );
    vi.stubGlobal('fetch', fetchMock);
    const { ask, log } = await fresh();
    expect(document.querySelector('[role="dialog"]')!.textContent).toContain(
      'You’re chatting with an AI assistant.',
    );
    expect(log()).toContain('Hi! I’m the salon’s AI assistant.');

    ask('Braids on Monday?');
    expect(document.querySelector('[role="status"]')!.textContent).toBe(
      'The assistant is replying…',
    );
    await settle();
    expect(log()).toContain('Monday 09:00 is free.');
    const first = JSON.parse(String(fetchMock.mock.calls[1]![1]!.body)) as {
      visitor: string;
      message: string;
      conversation: string | null;
    };
    expect(first.message).toBe('Braids on Monday?');
    expect(first.conversation).toBeNull();
    expect(first.visitor).toMatch(/^[a-f0-9]{48}$/);

    ask('Book it: Sipho, 082 555 0101, yes');
    await settle();
    const second = JSON.parse(String(fetchMock.mock.calls[2]![1]!.body)) as {
      visitor: string;
      conversation: string;
    };
    expect(second.conversation).toBe('C'.repeat(26));
    expect(second.visitor).toBe(first.visitor);
    const card = document.querySelector('[data-card="booking"]')!;
    expect(card.textContent).toContain('Knotless braids');
    expect(card.textContent).toContain('R450.00');
    expect(card.querySelector('a')!.getAttribute('href')).toBe(
      'https://glow.example/book/manage/1',
    );
    expect(document.querySelectorAll('[data-card] a')).toHaveLength(1); // a javascript: link is never shown

    // Another page of the site: the conversation carries on where it was.
    replies.push({ conversation: 'C'.repeat(26), mode: 'ai', reply: 'See you Monday.', cards: [] });
    const next = await fresh();
    expect(next.log()).toContain('You’re booked!');
    expect(next.log().split('Hi! I’m the salon’s AI assistant.')).toHaveLength(2); // the greeting once, not again
    next.ask('Thanks');
    await settle();
    expect(JSON.parse(String(fetchMock.mock.calls.at(-1)![1]!.body))).toMatchObject({
      conversation: 'C'.repeat(26),
    });
  });

  it('falls back to the business’s own answers when the receptionist isn’t available', async () => {
    let next: 'rules' | 'down' = 'rules';
    vi.stubGlobal(
      'fetch',
      vi.fn((url: string) =>
        url === '/chat'
          ? respond(config)
          : next === 'rules'
            ? respond({ conversation: 'C'.repeat(26), mode: 'rules', reply: null, cards: [] })
            : Promise.reject(new Error('offline')),
      ),
    );
    const { ask, log } = await fresh();
    ask('Where can I park?');
    await settle();
    expect(log()).toContain('Free parking behind us.');
    next = 'down';
    ask('do you do weddings');
    await settle();
    expect(log()).toContain('Not sure — talk to someone?');
    expect(document.querySelector('[role="status"]')!.textContent).toBe('');
  });

  it('asks the visitor’s language first, chats in it, and offers free times to tap (Sprint 75)', async () => {
    const fetchMock = vi.fn<(url: string, init?: RequestInit) => Promise<Response>>((url) =>
      url === '/chat'
        ? respond({
            ...config,
            ai: {
              ...config.ai,
              languages: [
                { code: 'en', name: 'English' },
                { code: 'zu', name: 'isiZulu' },
                { code: 'nso', name: 'Sesotho sa Leboa' },
              ],
              voice: true,
            },
          })
        : respond({
            conversation: 'C'.repeat(26),
            mode: 'ai',
            reply: 'Ngoloko kukhona isikhathi ngoMsombuluko.',
            cards: [],
            choices: [
              { title: '09:00', description: 'Monday' },
              { title: '10:00', description: 'Monday' },
            ],
          }),
    );
    vi.stubGlobal('fetch', fetchMock);
    const { ask, log } = await fresh();
    expect(log()).toContain('Which language would you like to chat in?');
    expect(log()).not.toContain('Hi! I’m the salon’s AI assistant.'); // the greeting comes once they've chosen
    const group = document.querySelector('[aria-label="Choose your language"]')!;
    expect([...group.querySelectorAll('button')].map((b) => b.textContent)).toContain(
      'Sesotho sa Leboa',
    );
    [...group.querySelectorAll('button')].find((b) => b.textContent === 'isiZulu')!.click();
    expect(document.querySelector('[aria-label="Choose your language"]')).toBeNull();
    expect(log()).toContain('Hi! I’m the salon’s AI assistant.');
    expect(document.querySelector('[title="Change language"]')!.textContent).toBe('isiZulu');

    ask('Ngifuna ukubhuka');
    await settle();
    expect(JSON.parse(String(fetchMock.mock.calls[1]![1]!.body))).toMatchObject({
      message: 'Ngifuna ukubhuka',
      language: 'zu',
    });
    const times = document.querySelector('[aria-label="Choose one"]')!;
    expect(times.querySelectorAll('button')).toHaveLength(2);
    expect((times as HTMLElement).style.overflowY).toBe('auto'); // a long list of times scrolls (Sprint 112)
    [...times.querySelectorAll('button')].find((b) => b.textContent?.startsWith('10:00'))!.click();
    await settle();
    expect(JSON.parse(String(fetchMock.mock.calls[2]![1]!.body))).toMatchObject({
      message: '10:00 (Monday)',
      language: 'zu',
    });
  });
});
