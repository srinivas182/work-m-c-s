import '@fontsource-variable/bricolage-grotesque';
import { useEffect, useRef, useState } from 'react';
import { type Design, drawPost, plain, type Size } from '../lib/postArt';

/**
 * Sprint 134b: a post's picture, drawn in the browser with the agent's own link on it. Drawn only when it scrolls into
 * view, as a light image (the full-size file is made when they save or share it).
 */
export function PostArt({
  design,
  link,
  size = 'square',
  className = '',
}: {
  design: Design;
  link: string;
  size?: Size;
  className?: string;
}) {
  const box = useRef<HTMLDivElement>(null);
  const [src, setSrc] = useState<string | null>(null);
  const [failed, setFailed] = useState(false);
  const [visible, setVisible] = useState(() => typeof IntersectionObserver === 'undefined');

  useEffect(() => {
    const el = box.current;
    if (!el || typeof IntersectionObserver === 'undefined') return;
    const io = new IntersectionObserver(
      (entries) => {
        if (entries.some((e) => e.isIntersecting)) {
          setVisible(true);
          io.disconnect();
        }
      },
      { rootMargin: '300px' },
    );
    io.observe(el);
    return () => io.disconnect();
  }, []);

  useEffect(() => {
    if (!visible) return;
    let url: string | null = null;
    let cancelled = false;
    const canvas = document.createElement('canvas');
    drawPost(canvas, design, link, size, size === 'tall' ? 0.36 : 0.5)
      .then((ok) => {
        if (!ok) throw new Error('no canvas');
        return new Promise<Blob | null>((r) => canvas.toBlob(r, 'image/jpeg', 0.86));
      })
      .then((blob) => {
        if (cancelled || !blob) return;
        url = URL.createObjectURL(blob);
        setSrc(url);
      })
      .catch(() => !cancelled && setFailed(true));
    return () => {
      cancelled = true;
      if (url) URL.revokeObjectURL(url);
    };
  }, [visible, design, link, size]);

  const ratio = size === 'tall' ? 'aspect-[9/16]' : 'aspect-square';
  return (
    <div ref={box} className={`bg-sunken relative w-full overflow-hidden ${ratio} ${className}`}>
      {src ? (
        <img
          src={src}
          alt={plain(design.headline ?? design.myth ?? '')}
          className="size-full object-cover"
        />
      ) : failed ? (
        <p className="text-fg grid size-full place-items-center p-6 text-center font-semibold">
          {plain(design.headline ?? design.myth ?? '')}
        </p>
      ) : (
        <span aria-hidden className="bg-neutral-4 absolute inset-0 animate-pulse" />
      )}
    </div>
  );
}
