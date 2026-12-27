import { readFileSync } from 'node:fs';
import AxeBuilder from '@axe-core/playwright';
import { expect, type Page, type TestInfo } from '@playwright/test';

/** Serious or critical WCAG 2.2 AA issues on the current page, as "rule: element, element". */
export async function accessibilityProblems(page: Page, exclude: string[] = []): Promise<string[]> {
  // Judge the settled page: wait for running animations and transitions (a toast fading in,
  // a colour change) — mid-animation, colours are briefly paler than anyone actually reads them.
  await page.evaluate(() =>
    Promise.all(
      document
        .getAnimations()
        // Only short, time-based ones: scroll-driven motion (sections rising into view) finishes only when scrolled,
        // and a hero's slow Ken Burns zoom moves the photo without changing any colour (20.2).
        .filter(
          (a) =>
            a.timeline === document.timeline &&
            a.effect?.getComputedTiming().iterations !== Infinity &&
            Number(a.effect?.getComputedTiming().endTime ?? 0) <= 3000,
        )
        .map((a) => a.finished.catch(() => undefined)),
    ),
  );
  // Toasts are left out of page scans: when two are stacked, axe misjudges the front toast's text colour
  // (measured: dark #262629 on white, nothing over it, yet reported grey) — an artefact of the overlapping,
  // transformed toasts. Toast contrast itself is checked on a single, settled toast in admin.spec.ts.
  let axe = new AxeBuilder({ page })
    .withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'])
    .exclude('[data-sonner-toaster]');
  for (const selector of exclude) axe = axe.exclude(selector);
  const results = await axe.analyze();
  return results.violations
    .filter((v) => v.impact === 'serious' || v.impact === 'critical')
    .map((v) => `${v.id}: ${v.nodes.map((n) => n.target.join(' ')).join(', ')}`);
}

/** No serious or critical WCAG 2.2 AA issues on the current page. */
export async function expectAccessible(page: Page) {
  expect(await accessibilityProblems(page)).toEqual([]);
}

/** Without an SMS provider, e2e writes messages to the log; read the newest code for this number. */
export function latestCode(e164: string): string {
  const log = readFileSync('storage/logs/laravel.log', 'utf8');
  const matches = [
    ...log.matchAll(new RegExp(`\\[sms → \\${e164}\\] Your WURK code is (\\d{6})`, 'g')),
  ];
  const code = matches.at(-1)?.[1];
  if (!code) throw new Error(`No code logged for ${e164}`);
  return code;
}

/** E2E mail goes to the log (MAIL_MAILER=log); the newest code emailed to this address (131). */
export function latestEmailCode(email: string): string {
  const log = readFileSync('storage/logs/laravel.log', 'utf8');
  let code: string | undefined;
  for (let at = log.indexOf(email); at !== -1; at = log.indexOf(email, at + 1)) {
    const near = log
      .slice(Math.max(0, at - 600), at + 600)
      .match(/Subject: (\d{6}) is your WURK code/);
    if (near) code = near[1];
  }
  if (!code) throw new Error(`No code emailed to ${email}`);
  return code;
}

/** Signs up a new business on the Start trial and returns its handle, signed in as its owner. */
export async function signUpBusiness(
  page: Page,
  testInfo: TestInfo,
  prefix: string,
  choice: { category: string; design: string } = {
    category: 'Salon & beauty',
    design: 'Warm salon (sample)',
  },
  pkg = 'start', // the package to sign up on (Grow and Pro include the shop)
): Promise<string> {
  const digits = String(Date.now()).slice(-7);
  const e164 = `+2782${digits}`;
  const handle = `${prefix}-${testInfo.project.name}-${digits}`;

  await page.goto(`/signup?package=${pkg}`);
  // Sprint 27: You → Your business → Your look → Go live.
  await page.getByLabel(/^First name/).fill('Thandi');
  await page.getByLabel(/^Last name/).fill('Mokoena');
  // 131: an email and a mobile number, each confirmed with its own code.
  const email = `${handle}@example.com`;
  await page.getByLabel(/^Email/).fill(email);
  await page.getByLabel(/^Mobile number/).fill(`082${digits}`);
  await page.getByLabel(/^Choose a password/).fill('sunny days in durban');
  await page.getByRole('button', { name: 'Send my codes' }).click();
  await expect(page.getByRole('heading', { level: 1, name: 'Check it’s you' })).toBeVisible();
  await page
    .getByRole('group', { name: 'Email code' })
    .getByRole('textbox')
    .first()
    .fill(latestEmailCode(email));
  await page
    .getByRole('group', { name: 'Mobile code' })
    .getByRole('textbox')
    .first()
    .fill(latestCode(e164));
  await expect(
    page.getByRole('heading', { level: 1, name: 'Tell us about your business' }),
  ).toBeVisible();
  await page.getByLabel(/^Business name/).fill(`E2E Studio ${digits}`); // never a seeded name (e.g. "Glow Salon")
  await page.getByRole('radio', { name: new RegExp(choice.category) }).click();
  await page.getByLabel(/^Your web address/).fill(handle);
  await expect(page.getByLabel('Available')).toBeVisible();
  await page.getByRole('button', { name: 'Continue' }).click();
  await expect(page.getByRole('heading', { level: 1, name: 'Choose your look' })).toBeVisible();
  await page
    .getByRole('radio', { name: new RegExp(choice.design.replace(/[()]/g, '\\$&')) })
    .click();
  await page.getByRole('button', { name: 'Continue' }).click();
  await expect(
    page.getByRole('heading', { level: 1, name: 'Choose a package and go live' }),
  ).toBeVisible();
  await page.getByRole('button', { name: 'Create my business' }).click();
  await expect(page).toHaveURL(new RegExp(`/signup/done/${handle}$`)); // Sprint 97: "You're live"
  await page.getByRole('link', { name: 'Go to my back office' }).click();
  await expect(page).toHaveURL(new RegExp(`/${handle}\\?welcome=1$`));

  return handle;
}

/**
 * WCAG 2.2 "Focus not obscured" (2.4.11): Tab through the page; every focused control must be at least partly
 * visible — not hidden behind a sticky header, bottom bar or panel. Returns the controls that were fully covered.
 */
export async function focusObscured(page: Page, presses = 25): Promise<string[]> {
  const hidden: string[] = [];
  await page.evaluate(() => (document.activeElement as HTMLElement | null)?.blur());
  for (let i = 0; i < presses; i++) {
    await page.keyboard.press('Tab');
    const problem = await page.evaluate(() => {
      const el = document.activeElement as HTMLElement | null;
      if (!el || el === document.body) return null;
      const r = el.getBoundingClientRect();
      if (r.width === 0 || r.height === 0) return null; // e.g. a skip link before it's shown
      // Sample points across the control: visible if any of them hits the control itself.
      // Only the part on screen counts: a tall control (a table that scrolls sideways) is seen if its visible part is.
      const top = Math.max(r.top, 0);
      const bottom = Math.min(r.bottom, innerHeight);
      const left = Math.max(r.left, 0);
      const right = Math.min(r.right, innerWidth);
      const w = Math.max(right - left, 0);
      const h = Math.max(bottom - top, 0);
      const points = [
        [0.5, 0.5],
        [0.15, 0.5],
        [0.85, 0.5],
        [0.5, 0.15],
        [0.5, 0.85],
      ].map(([x, y]) => [left + w * (x ?? 0.5), top + h * (y ?? 0.5)]);
      const seen = points.some(([x, y]) => {
        if ((x ?? 0) < 0 || (y ?? 0) < 0 || (x ?? 0) > innerWidth || (y ?? 0) > innerHeight)
          return false;
        const hit = document.elementFromPoint(x ?? 0, y ?? 0);
        return hit !== null && (hit === el || el.contains(hit) || hit.contains(el));
      });
      if (seen) return null;
      const name = el.getAttribute('aria-label') ?? el.textContent?.trim().slice(0, 40) ?? '';
      return `${el.tagName.toLowerCase()} “${name}”`;
    });
    if (problem && !hidden.includes(problem)) hidden.push(problem);
  }
  return hidden;
}
