/**
 * Sprint 139: "Make a logo" — six logos from the business's name in its colours and font; one tap saves the wide logo
 * and the square icon. And "Use your logo's colours": the colours an uploaded logo is made of, as one-tap choices.
 */
import { Check, Wand2 } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import {
  drawIcon,
  drawLogo,
  LOGO_STYLES,
  logoColours,
  type LogoInput,
  type LogoStyle,
} from '../site/logoMaker';
import { firstError, request } from './http';
import { Button } from '@/design-system/components/button';
import { __ } from '@/i18n';

function Preview({
  style,
  input,
  selected,
  onPick,
}: {
  style: LogoStyle;
  input: LogoInput;
  selected: boolean;
  onPick: () => void;
}) {
  const ref = useRef<HTMLCanvasElement>(null);
  useEffect(() => {
    const ctx = ref.current?.getContext('2d');
    if (!ctx) return;
    let live = true;
    const family = input.font.split(',')[0]?.trim() ?? '';
    const draw = () => live && drawLogo(ctx, style, input);
    // The brand's font may still be loading: draw now, and again when it's ready.
    draw();
    void document.fonts
      ?.load(`700 64px ${family}`)
      .then(draw)
      .catch(() => undefined);
    return () => {
      live = false;
    };
  }, [style, input]);
  return (
    <button
      type="button"
      aria-pressed={selected}
      aria-label={__('Logo style: :style', { style })}
      onClick={onPick}
      className={`relative grid place-items-center rounded-xl border bg-white p-2 ${selected ? 'border-primary ring-primary/30 ring-2' : 'border-border'}`}
    >
      <canvas ref={ref} width={1200} height={400} className="h-auto w-full" />
      {selected && (
        <Check
          aria-hidden
          className="bg-primary text-primary-fg absolute top-1.5 right-1.5 size-5 rounded-full p-0.5"
        />
      )}
    </button>
  );
}

async function upload(
  photosUrl: string,
  canvas: HTMLCanvasElement,
  filename: string,
): Promise<string> {
  const blob = await new Promise<Blob | null>((r) => canvas.toBlob(r, 'image/png'));
  if (!blob) throw new Error(__('The logo couldn’t be made on this device.'));
  const form = new FormData();
  form.append('photo', new File([blob], filename, { type: 'image/png' }));
  const { status, data } = await request<{ src: string }>('POST', photosUrl, form);
  if (status !== 201) throw new Error(firstError(data) ?? __('The logo couldn’t be saved.'));
  return data.src;
}

export function LogoMaker({
  input,
  photosUrl,
  onSaved,
}: {
  input: LogoInput;
  photosUrl: string;
  onSaved: (logo: string, icon: string) => void;
}) {
  const [open, setOpen] = useState(false);
  const [style, setStyle] = useState<LogoStyle>('badge');
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState<string | null>(null);

  async function save() {
    setBusy(true);
    setError(null);
    try {
      const wide = document.createElement('canvas');
      wide.width = 1200;
      wide.height = 400;
      const wideCtx = wide.getContext('2d');
      if (wideCtx) drawLogo(wideCtx, style, input);
      const square = document.createElement('canvas');
      square.width = 512;
      square.height = 512;
      const squareCtx = square.getContext('2d');
      if (squareCtx) drawIcon(squareCtx, input);
      const slug =
        input.name
          .toLowerCase()
          .replace(/[^a-z0-9]+/g, '-')
          .replace(/^-|-$/g, '') || 'logo';
      onSaved(
        await upload(photosUrl, wide, `${slug}-logo.png`),
        await upload(photosUrl, square, `${slug}-icon.png`),
      );
      setOpen(false);
    } catch (e) {
      setError((e as Error).message);
    } finally {
      setBusy(false);
    }
  }

  if (!open) {
    return (
      <Button type="button" variant="secondary" className="w-fit" onClick={() => setOpen(true)}>
        <Wand2 /> {__('Make a logo for me')}
      </Button>
    );
  }
  return (
    <div className="border-border bg-surface-2 grid gap-3 rounded-2xl border p-3">
      <p className="text-sm">
        {__(
          'Made from your business name, colours and font. Change those below and the logos follow.',
        )}
      </p>
      <div className="grid grid-cols-2 gap-2">
        {LOGO_STYLES.map((s) => (
          <Preview
            key={s}
            style={s}
            input={input}
            selected={s === style}
            onPick={() => setStyle(s)}
          />
        ))}
      </div>
      <div className="flex flex-wrap gap-2">
        <Button type="button" loading={busy} onClick={() => void save()}>
          {__('Use this logo')}
        </Button>
        <Button type="button" variant="ghost" onClick={() => setOpen(false)}>
          {__('Cancel')}
        </Button>
      </div>
      <p className="text-fg-muted text-xs">
        {__('Saves a wide logo and a square icon for browser tabs and your WURK app.')}
      </p>
      {error && (
        <p role="alert" className="text-danger-11 text-sm">
          {error}
        </p>
      )}
    </div>
  );
}

/** The colours in the business's logo, as one-tap choices for the main and second colour. */
export function LogoColours({
  logo,
  onPick,
}: {
  logo: string;
  onPick: (primary: string, secondary: string | null) => void;
}) {
  const [colours, setColours] = useState<string[]>([]);
  useEffect(() => {
    const img = new Image();
    img.crossOrigin = 'anonymous';
    img.onload = () => {
      try {
        const c = document.createElement('canvas');
        const scale = Math.min(1, 160 / Math.max(img.width, img.height));
        c.width = Math.max(1, Math.round(img.width * scale));
        c.height = Math.max(1, Math.round(img.height * scale));
        const ctx = c.getContext('2d');
        if (!ctx) return;
        ctx.drawImage(img, 0, 0, c.width, c.height);
        setColours(logoColours(ctx.getImageData(0, 0, c.width, c.height).data));
      } catch {
        setColours([]); // a logo from another site can't be read: nothing to offer
      }
    };
    img.src = logo;
  }, [logo]);
  if (colours.length === 0) return null;
  return (
    <div className="grid gap-2">
      <span className="text-sm font-medium">{__('Use your logo’s colours')}</span>
      <div className="flex flex-wrap gap-2">
        {colours.map((c, i) => (
          <button
            key={c}
            type="button"
            onClick={() => onPick(c, colours[i === 0 ? 1 : 0] ?? null)}
            className="border-border flex items-center gap-2 rounded-full border py-1 pr-3 pl-1 text-xs font-medium"
          >
            <span
              aria-hidden
              className="size-6 rounded-full ring-1 ring-black/10"
              style={{ background: c }}
            />
            {c}
          </button>
        ))}
      </div>
    </div>
  );
}
