import type * as Panel from './site-chat-panel';

// The website chat's loader: tiny, so pages stay fast. The panel loads only when the chat is first opened.
const button = document.querySelector<HTMLButtonElement>('[data-chat-open]');
if (button) {
  let panel: Promise<typeof Panel> | null = null;
  button.addEventListener('click', () => {
    panel ??= import('./site-chat-panel');
    // Every click opens it: after it's closed, the same button opens it again (it once only worked the first time).
    void panel.then((m) => m.openChat(button));
  });
  // Sprint 107: "Ask about this product" (and any [data-chat-ask] link) opens the chat with the question typed in;
  // without the chat, the link goes where it points.
  document.addEventListener('click', (e) => {
    const ask = (e.target as Element | null)?.closest?.('[data-chat-ask]');
    if (!ask) return;
    e.preventDefault();
    panel ??= import('./site-chat-panel');
    void panel.then(async (m) => {
      await m.openChat(button);
      m.prefill(ask.getAttribute('data-chat-ask') ?? '');
    });
  });
}
export {}; // a module, so its test can import it
