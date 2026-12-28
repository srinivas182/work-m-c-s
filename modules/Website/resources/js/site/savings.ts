/** Sprint 134a: the solar savings estimate, shared by the Savings block and its island on published sites. */

export const BILL_MIN = 500;
export const BILL_MAX = 10000;

const num = (v: string, fallback: number) => {
  const n = Number(String(v).replace(/[^0-9.]/g, ''));
  return Number.isFinite(n) && n > 0 ? n : fallback;
};

/**
 * Sprint 134a: what the estimate says for a monthly bill. The system is sized to cover about 70% of the use (panels
 * at 80% of rated output, 550 W each); the saving is a range (60–80% of the bill) because habits and batteries differ.
 */
export function estimate(bill: number, p: { rate: string; sunHours: string; costPerKw: string }) {
  const rate = num(p.rate, 3.4);
  const sun = num(p.sunHours, 5);
  const kwhDay = bill / rate / 30;
  const kw = Math.max(1.5, Math.round(((kwhDay * 0.7) / (sun * 0.8)) * 2) / 2);
  const panels = Math.ceil((kw * 1000) / 550);
  const low = bill * 0.6;
  const high = bill * 0.8;
  const cost = num(p.costPerKw, 0);
  const payback = cost > 0 ? (kw * cost) / (((low + high) / 2) * 12) : null;
  return { kw, panels, low, high, payback };
}

/** The quote button's link with the bill on it: "/quote" → "/quote?bill=2500", "#quote" → "?bill=2500#quote". */
export function quoteHref(base: string, bill: number): string {
  const [path = '', hash = ''] = (base || '#quote').split('#');
  return `${path}${path.includes('?') ? '&' : '?'}bill=${bill}${hash ? `#${hash}` : ''}`;
}

/** R2 500 — the same on the server and in every browser (toLocaleString's spaces differ by engine). */
export function rands(n: number): string {
  return `R${String(Math.round(n)).replace(/\B(?=(\d{3})+(?!\d))/g, ' ')}`;
}
