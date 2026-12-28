/**
 * Sprint 143: the instant estimate — shared by the Estimate block and its island on published sites. The visitor picks
 * a service, how many and any extras; they see a price range (the business's prices, a little either side, because the
 * final price is confirmed on the day) and send it to the business as a quote request.
 */
import { rands } from './savings';

export interface EstimateItem {
  name: string;
  /** cents, for one */
  price: number;
}

export interface EstimateChoice {
  service: number;
  qty: number;
  extras: number[];
}

/** The range around the business's own total: 10% under to 15% over (call-outs, condition, parts). */
export function estimateRange(items: EstimateItem[], extras: EstimateItem[], c: EstimateChoice) {
  const service = items[c.service] ?? items[0];
  const qty = Math.max(1, Math.min(99, Math.round(c.qty) || 1));
  const total =
    (service?.price ?? 0) * qty + c.extras.reduce((sum, i) => sum + (extras[i]?.price ?? 0), 0);
  const low = Math.round((total * 0.9) / 1000) * 10; // to the nearest R10, in rand
  const high = Math.round((total * 1.15) / 1000) * 10;
  return { total: total / 100, low, high };
}

/** What the quote request says: "Deep clean × 3 (rooms) + Oven clean. Estimate on your website: R1 200–R1 450." */
export function estimateSummary(
  items: EstimateItem[],
  extras: EstimateItem[],
  c: EstimateChoice,
  unit: string,
): string {
  const service = items[c.service] ?? items[0];
  const r = estimateRange(items, extras, c);
  const qty = Math.max(1, Math.round(c.qty) || 1);
  const picked = c.extras.map((i) => extras[i]?.name).filter(Boolean);
  return (
    `${service?.name ?? ''}${qty > 1 ? ` × ${qty}${unit ? ` ${unit}` : ''}` : ''}` +
    (picked.length ? ` + ${picked.join(', ')}` : '') +
    `. Estimate on your website: ${rands(r.low)}–${rands(r.high)}.`
  );
}

/** The quote button's link with the summary on it: "#quote" → "?est=…#quote". */
export function estimateHref(base: string, summary: string): string {
  const [path = '', hash = ''] = (base || '#quote').split('#');
  return `${path}${path.includes('?') ? '&' : '?'}est=${encodeURIComponent(summary.slice(0, 300))}${hash ? `#${hash}` : ''}`;
}
