import { Link } from '@inertiajs/react';
import { Plus, type LucideIcon } from 'lucide-react';
import { useEffect, useState } from 'react';

interface MainActionProps {
  label: string;
  /** Another page (New job)… */
  href?: string;
  /** …or a form further down this one, by id: it scrolls there and puts the cursor in it. */
  target?: string;
  /** …or anything else (open the product editor). */
  onClick?: () => void;
  icon?: LucideIcon;
}

/**
 * Sprint 128.4 — phone first: the page's main job one thumb away. On phones a button sits at the bottom left, above
 * the menu bar (Ask WURK keeps the right). It steps aside while its form is already on the screen. Laptops have it in
 * the page itself, so it isn't drawn there.
 */
export function MainAction({ label, href, target, onClick, icon: Icon = Plus }: MainActionProps) {
  const [inView, setInView] = useState(false);
  useEffect(() => {
    const el = target ? document.getElementById(target) : null;
    if (!el || typeof IntersectionObserver === 'undefined') return;
    const io = new IntersectionObserver(([e]) => setInView(Boolean(e?.isIntersecting)), {
      threshold: 0.2,
    });
    io.observe(el);
    return () => io.disconnect();
  }, [target]);
  if (inView) return null;
  const cls =
    'bg-primary text-primary-fg focus-visible:ring-ring fixed bottom-20 left-4 z-30 inline-flex h-12 max-w-[calc(100%-11rem)] items-center gap-2 rounded-full px-4 text-sm font-semibold shadow-lg focus-visible:ring-2 focus-visible:outline-none md:hidden';
  const body = (
    <>
      <Icon aria-hidden className="size-5 shrink-0" />
      <span className="truncate">{label}</span>
    </>
  );
  if (href)
    return (
      <Link data-app-chrome href={href} className={cls}>
        {body}
      </Link>
    );
  return (
    <button
      type="button"
      data-app-chrome
      className={cls}
      onClick={() => {
        onClick?.();
        const el = target ? document.getElementById(target) : null;
        if (el) {
          el.scrollIntoView({ behavior: 'smooth', block: 'start' });
          el.querySelector<HTMLElement>('input, select, textarea')?.focus({ preventScroll: true });
        }
      }}
    >
      {body}
    </button>
  );
}
