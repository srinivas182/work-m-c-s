import { expect, it, vi } from 'vitest';

const openChat = vi.fn(() => Promise.resolve());
vi.mock('./site-chat-panel', () => ({ openChat }));

it('opens the chat on every click, so it opens again after being closed', async () => {
  document.body.innerHTML = '<button data-chat-open aria-label="Chat with us">Chat</button>';
  await import('./site-chat');
  const button = document.querySelector<HTMLButtonElement>('[data-chat-open]')!;
  button.click();
  await vi.waitFor(() => expect(openChat).toHaveBeenCalledTimes(1));
  button.click(); // after closing it
  await vi.waitFor(() => expect(openChat).toHaveBeenCalledTimes(2));
});
