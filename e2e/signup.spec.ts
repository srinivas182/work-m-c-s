import { readFileSync } from 'node:fs';
import AxeBuilder from '@axe-core/playwright';
import { expect, test, type Page } from './fixtures';

async function expectAccessible(page: Page) {
  const results = await new AxeBuilder({ page })
    .withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'])
    .analyze();
  const serious = results.violations.filter(
    (v) => v.impact === 'serious' || v.impact === 'critical',
  );
  expect(
    serious.map((v) => `${v.id}: ${v.nodes.map((n) => n.target.join(' ')).join(', ')}`),
  ).toEqual([]);
}

/** Without an SMS provider, e2e writes messages to the log; read the newest code for this number. */
function latestCode(e164: string): string {
  const log = readFileSync('storage/logs/laravel.log', 'utf8');
  const matches = [
    ...log.matchAll(new RegExp(`\\[sms → \\${e164}\\] Your WURK code is (\\d{6})`, 'g')),
  ];
  const code = matches.at(-1)?.[1];
  if (!code) throw new Error(`No code logged for ${e164}`);
  return code;
}

/** E2E mail goes to the log (MAIL_MAILER=log); the newest code emailed to this address (131). */
function latestEmailCode(email: string): string {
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

test('a new owner signs up from the pricing page and lands in their back office', async ({
  page,
}, testInfo) => {
  const digits = String(Date.now()).slice(-7);
  const local = `082${digits}`;
  const e164 = `+2782${digits}`;
  const handle = `e2e-${testInfo.project.name}-${digits}`;

  await page.goto(`http://wurk.test:${process.env.E2E_PORT ?? 8123}/pricing`);
  // The marketing site links to the app host; in e2e that is this same server on 127.0.0.1.
  const href = await page
    .getByRole('link', { name: 'Try Start free for 14 days' })
    .first()
    .getAttribute('href');
  await page.goto(`/signup${href?.slice(href.indexOf('?')) ?? ''}`);

  // Sprint 27: You → Your business → Your look → Go live.
  await expect(
    page.getByRole('heading', { level: 1, name: 'Start your free trial' }),
  ).toBeVisible();
  await expectAccessible(page);
  await page.getByLabel(/^First name/).fill('Ayanda');
  await page.getByLabel(/^Last name/).fill('Khumalo');
  // 131: an email and a mobile number (South Africa's +27 is chosen already), each with its own code.
  const email = `${handle}@example.com`;
  await page.getByLabel(/^Email/).fill(email);
  await page.getByLabel(/^Mobile number/).fill(local);
  await page.getByLabel(/^Choose a password/).fill('sunny days in durban');
  await page.getByRole('button', { name: 'Send my codes' }).click();

  await expect(page.getByRole('heading', { level: 1, name: 'Check it’s you' })).toBeVisible();
  await expectAccessible(page);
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
  await page.getByLabel(/^Business name/).fill(`E2E Studio ${digits}`);
  // The web address follows the name until the owner types their own.
  await expect(page.getByLabel(/^Your web address/)).toHaveValue(`e2e-studio-${digits}`);
  await page.getByRole('searchbox', { name: 'Search kinds of business' }).fill('salon');
  await page.getByRole('radio', { name: /Salon & beauty/ }).click();
  await page.getByLabel(/^Your web address/).fill(handle);
  await expect(page.getByLabel('Available')).toBeVisible();
  // Their website, live beside the form, in the industry's design with their name (desktop; behind a toggle on phones).
  if (testInfo.project.name === 'desktop') {
    await expect(page.getByTitle('Preview of your website')).toHaveAttribute(
      'src',
      new RegExp(`/templates/[a-z0-9-]+/preview\\?embed=1.*name=E2E%20Studio%20${digits}`),
    );
  } else {
    await page.getByText('Preview your website').click();
    await expect(page.getByTitle('Preview of your website')).toBeAttached();
  }
  await expectAccessible(page);
  await page.getByRole('button', { name: 'Continue' }).click();

  await expect(page.getByRole('heading', { level: 1, name: 'Choose your look' })).toBeVisible();
  await expectAccessible(page);
  await page.getByRole('radio', { name: /Warm salon \(sample\)/ }).click();
  await page.getByRole('radio', { name: /Luxury/ }).click();
  await page.getByRole('button', { name: 'Continue' }).click();

  await expect(
    page.getByRole('heading', { level: 1, name: 'Choose a package and go live' }),
  ).toBeVisible();
  await expectAccessible(page);
  await page.getByRole('radio', { name: /^Start\b/ }).click();
  await expect(page.getByText('14-day free trial starts now')).toBeVisible();
  await page.getByRole('button', { name: 'Create my business' }).click();

  // Sprint 97: "You're live" — the website and the back office, with the first steps.
  await expect(page).toHaveURL(new RegExp(`/signup/done/${handle}$`));
  await expect(
    page.getByRole('heading', { level: 1, name: `E2E Studio ${digits} is live!` }),
  ).toBeVisible();
  await expectAccessible(page);
  await page.getByRole('link', { name: 'Go to my back office' }).click();
  await expect(page).toHaveURL(new RegExp(`/${handle}\\?welcome=1$`));
  await expect(page.getByRole('heading', { level: 1, name: `E2E Studio ${digits}` })).toBeVisible();

  // Website: pages list, add a page through the dialog.
  await page.goto(`/${handle}/website/pages`);
  await expect(page.getByRole('heading', { level: 1, name: 'Website pages' })).toBeVisible();
  await expectAccessible(page);
  await page.getByRole('button', { name: 'Add page' }).click();
  await page.getByLabel(/^Page title/).fill('Our services');
  await page.getByRole('dialog').getByRole('button', { name: 'Add page' }).click();
  await expect(page.getByRole('list', { name: 'Pages' }).getByText('Our services')).toBeVisible();
  await expect(page.getByText('/our-services')).toBeVisible();

  // Billing: their trial, the price incl. VAT, and where to add a card.
  await page.goto(`/${handle}/settings/billing`);
  await expect(page.getByRole('heading', { level: 1, name: 'Billing' })).toBeVisible();
  await expect(page.getByText('R299 a month incl. VAT')).toBeVisible();
  await expect(page.getByText('Free trial')).toBeVisible();
  await expect(page.getByRole('heading', { name: 'Debit order' })).toBeVisible();
  await page.getByRole('button', { name: 'Set up a debit order' }).click();
  await expect(page.getByLabel(/^Account holder’s ID number/)).toBeVisible();
  await expect(page.getByRole('heading', { name: 'Change package' })).toBeVisible();
  // Credits (Sprint 15.5b): the monthly usage summary is on by default.
  await expect(page.getByRole('form', { name: 'Credit settings' })).toBeVisible();
  await expect(
    page.getByRole('checkbox', { name: 'Email me a monthly summary of the credits we used' }),
  ).toBeChecked();
  await expectAccessible(page);
});
