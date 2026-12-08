import { useEffect, useRef, useState } from 'react';
import type * as MapLibre from 'maplibre-gl';

/**
 * Shop Local's map (Sprint 74): OpenStreetMap through the style HQ sets (OpenFreeMap by default — no key). The map
 * library (MapLibre) loads only when a map is shown, so pages without one stay light.
 *
 * - With `markers`: a pin per business; tapping one shows its name and opens its profile.
 * - With `onPick`: the owner's pin, moved by tapping the map or dragging it ("place my business").
 */
export interface MapMarker {
  lat: number;
  lng: number;
  label: string;
  sub?: string;
  href?: string;
}

type MapLib = typeof MapLibre;

export function ShopMap({
  style,
  markers = [],
  pick,
  onPick,
  className = 'h-[420px]',
  label,
}: {
  style: string;
  markers?: MapMarker[];
  /** The owner's pin (picker mode). */
  pick?: { lat: number; lng: number } | null;
  onPick?: (p: { lat: number; lng: number }) => void;
  className?: string;
  label: string;
}) {
  const box = useRef<HTMLDivElement>(null);
  const map = useRef<MapLibre.Map | null>(null);
  const lib = useRef<MapLib | null>(null);
  const pins = useRef<MapLibre.Marker[]>([]);
  const picker = useRef<MapLibre.Marker | null>(null);
  const pickRef = useRef(onPick);
  useEffect(() => {
    pickRef.current = onPick;
  }, [onPick]);
  const [failed, setFailed] = useState(false);
  const [ready, setReady] = useState(false);

  // The map itself, once.
  useEffect(() => {
    let gone = false;
    (async () => {
      try {
        const [m] = await Promise.all([
          import('maplibre-gl'),
          import('maplibre-gl/dist/maplibre-gl.css'),
        ]);
        if (gone || !box.current) return;
        lib.current = m;
        const start = pick ?? markers[0] ?? { lat: -28.5, lng: 24.7 }; // South Africa
        const instance = new m.Map({
          container: box.current,
          style,
          center: [start.lng, start.lat],
          zoom: pick || markers.length === 1 ? 13 : markers.length ? 9 : 4.3,
          attributionControl: { compact: true },
          cooperativeGestures: !onPick, // a page scrolls past the map unless two fingers / Ctrl are used
        });
        instance.addControl(new m.NavigationControl({ showCompass: false }), 'top-right');
        instance.on('error', () => setFailed(true));
        instance.on('load', () => setReady(true));
        if (onPick) {
          instance.on('click', (e) => pickRef.current?.({ lat: e.lngLat.lat, lng: e.lngLat.lng }));
        }
        map.current = instance;
      } catch {
        setFailed(true);
      }
    })();
    return () => {
      gone = true;
      map.current?.remove();
      map.current = null;
    };
    // eslint-disable-next-line react-hooks/exhaustive-deps -- created once; markers and the pin are kept in step below
  }, [style]);

  // The businesses' pins.
  useEffect(() => {
    const m = lib.current;
    const instance = map.current;
    if (!m || !instance || !ready) return;
    pins.current.forEach((p) => p.remove());
    pins.current = markers.map((k) => {
      const popup = new m.Popup({ offset: 24, closeButton: false });
      const body = document.createElement('div');
      const name = document.createElement(k.href ? 'a' : 'strong');
      name.textContent = k.label;
      if (k.href) {
        (name as HTMLAnchorElement).href = k.href;
        name.className = 'font-semibold underline';
      }
      body.appendChild(name);
      if (k.sub) {
        const sub = document.createElement('p');
        sub.textContent = k.sub;
        sub.className = 'text-xs';
        body.appendChild(sub);
      }
      popup.setDOMContent(body);
      return new m.Marker({ color: '#5A39D8' })
        .setLngLat([k.lng, k.lat])
        .setPopup(popup)
        .addTo(instance);
    });
    if (markers.length > 1) {
      const b = new m.LngLatBounds();
      markers.forEach((k) => b.extend([k.lng, k.lat]));
      instance.fitBounds(b, { padding: 48, maxZoom: 14, duration: 0 });
    }
  }, [markers, ready]);

  // The owner's pin.
  useEffect(() => {
    const m = lib.current;
    const instance = map.current;
    if (!m || !instance || !ready || !onPick) return;
    if (!pick) {
      picker.current?.remove();
      picker.current = null;
      return;
    }
    if (!picker.current) {
      picker.current = new m.Marker({ color: '#5A39D8', draggable: true })
        .setLngLat([pick.lng, pick.lat])
        .addTo(instance);
      picker.current.on('dragend', () => {
        const p = picker.current?.getLngLat();
        if (p) pickRef.current?.({ lat: p.lat, lng: p.lng });
      });
    } else {
      picker.current.setLngLat([pick.lng, pick.lat]);
    }
    instance.easeTo({ center: [pick.lng, pick.lat], zoom: Math.max(instance.getZoom(), 14) });
  }, [pick, ready, onPick]);

  return (
    <div
      className={`relative overflow-hidden rounded-3xl bg-[#EDEAF6] ring-1 ring-[#E7E3F5] ${className}`}
    >
      <div ref={box} role="region" aria-label={label} className="absolute inset-0" />
      {failed && (
        <p className="absolute inset-x-4 top-4 rounded-xl bg-white p-3 text-sm text-neutral-900 shadow">
          The map couldn’t load just now. The list still shows every business.
        </p>
      )}
    </div>
  );
}

/** "Near me": the browser asks the visitor; nothing is stored. */
export function locate(): Promise<{ lat: number; lng: number }> {
  return new Promise((resolve, reject) => {
    if (!('geolocation' in navigator)) {
      reject(new Error('unsupported'));
      return;
    }
    navigator.geolocation.getCurrentPosition(
      (p) => resolve({ lat: p.coords.latitude, lng: p.coords.longitude }),
      (e) => reject(e),
      { enableHighAccuracy: false, timeout: 10000, maximumAge: 300000 },
    );
  });
}

/** Saved businesses (a visitor's favourites, in this browser only; Shop Local visitors aren't signed in). */
const KEY = 'wurk.shoplocal.saved';

export function savedHandles(): string[] {
  try {
    const v = JSON.parse(window.localStorage.getItem(KEY) ?? '[]');
    return Array.isArray(v)
      ? v.filter((h): h is string => typeof h === 'string').slice(0, 100)
      : [];
  } catch {
    return [];
  }
}

export function toggleSaved(handle: string): boolean {
  const now = savedHandles();
  const on = !now.includes(handle);
  const next = on ? [handle, ...now].slice(0, 100) : now.filter((h) => h !== handle);
  try {
    window.localStorage.setItem(KEY, JSON.stringify(next));
  } catch {
    /* private window: saving just doesn't stick */
  }
  window.dispatchEvent(new Event('wurk:saved'));
  return on;
}

export function useSaved(): string[] {
  const [saved, setSaved] = useState<string[]>([]);
  useEffect(() => {
    const read = () => setSaved(savedHandles());
    read();
    window.addEventListener('wurk:saved', read);
    window.addEventListener('storage', read);
    return () => {
      window.removeEventListener('wurk:saved', read);
      window.removeEventListener('storage', read);
    };
  }, []);
  return saved;
}
