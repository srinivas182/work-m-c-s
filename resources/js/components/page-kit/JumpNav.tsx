import { __ } from '@/i18n';

/**
 * "On this page" for long settings pages. Stays in view while scrolling so any part is
 * one tap away. Give each target section `id` and `className="scroll-mt-32"`.
 */
export function JumpNav({ items }: { items: [id: string, label: string][] }) {
  return (
    <nav
      aria-label={__('On this page')}
      className="bg-canvas/90 supports-[backdrop-filter]:bg-canvas/75 sticky top-16 z-20 -mx-1 flex gap-2 overflow-x-auto px-1 py-2 text-sm backdrop-blur"
    >
      {items.map(([id, label]) => (
        <a
          key={id}
          href={`#${id}`}
          className="border-border bg-surface hover:border-border-strong shrink-0 rounded-full border px-3 py-1.5 font-medium whitespace-nowrap"
        >
          {label}
        </a>
      ))}
    </nav>
  );
}
