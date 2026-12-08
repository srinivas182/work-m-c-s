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
}
export {}; // a module, so its test can import it
