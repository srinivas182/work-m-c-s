/**
 * The phone's floating booking button waits until the visitor scrolls past the first screen (Dec 2026): on arrival the
 * hero's own button is right there, and two identical buttons stacked looked broken on a phone. While away it's inert,
 * so it's neither seen nor reached by the keyboard; on a short page (nothing to scroll past) it shows straight away.
 */
export function dockAfterFirstScreen(doc: Document = document): void {
  const win = doc.defaultView;
  if (win === null) return;
  const update = () => {
    const dock = doc.querySelector<HTMLElement>('.s-dock');
    if (dock === null) return;
    const short = doc.documentElement.scrollHeight <= win.innerHeight * 1.4;
    const away = !short && win.scrollY < win.innerHeight * 0.5;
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
