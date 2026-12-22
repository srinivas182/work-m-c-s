/**
 * The phone's floating booking button waits until the visitor scrolls past the first screen (Dec 2026): on arrival the
 * hero's own button is right there, and two identical buttons stacked looked broken on a phone. While away it's inert,
 * so it's neither seen nor reached by the keyboard; on a short page (nothing to scroll past) it shows straight away.
 * It also steps aside on the page it leads to, and while a form's own button is on screen (122.7).
 */
export function dockAfterFirstScreen(doc: Document = document): void {
  const win = doc.defaultView;
  if (win === null) return;
  const update = () => {
    const dock = doc.querySelector<HTMLElement>('.s-dock');
    if (dock === null) return;
    const short = doc.documentElement.scrollHeight <= win.innerHeight * 1.4;
    // 122.7: never a second "Book" button on the page the visitor is booking on: the dock goes when it leads to this
    // very page (or a part of it), or while the page's own form button is on screen.
    const target = (() => {
      try {
        return new URL(dock.getAttribute('href') ?? '', win.location.href);
      } catch {
        return null;
      }
    })();
    const here =
      target !== null &&
      target.pathname === win.location.pathname &&
      doc.querySelector('form, [data-island="booking"]') !== null;
    const formButtonShowing = [
      ...doc.querySelectorAll<HTMLElement>(
        'section form button[type="submit"], [data-island="booking"] button',
      ),
    ].some((b) => {
      const r = b.getBoundingClientRect();
      return r.height > 0 && r.bottom > 0 && r.top < win.innerHeight;
    });
    const away = here || formButtonShowing || (!short && win.scrollY < win.innerHeight * 0.5);
    dock.toggleAttribute('data-away', away);
    dock.inert = away;
  };
  win.addEventListener('scroll', update, { passive: true });
  win.addEventListener('resize', update);
  win.addEventListener('load', update);
  update();
  requestAnimationFrame(update); // pages drawn by script (a template preview) add the button after this runs
  win.setTimeout(update, 600);
}
