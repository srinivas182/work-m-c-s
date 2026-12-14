import AxeBuilder from '@axe-core/playwright';
import { expect, test, type Page } from './fixtures';
import { totp } from './totp';

const SECRET = 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP';

async function expectAccessible(page: Page) {
  // Scan what people actually read: wait for toasts to finish their fade-in
  // (axe measures contrast at the current opacity, so a half-faded toast fails).
  await page.waitForFunction(() =>
    Array.from(document.querySelectorAll('[data-sonner-toast]')).every(
      (t) => getComputedStyle(t).opacity === '1',
    ),
  );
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

// The admin host is "localhost" in the e2e environment; the business back office is 127.0.0.1.
test('WURK staff sign in with an authenticator and run the admin', async ({ page }, testInfo) => {
  test.setTimeout(150_000); // a long walk through the admin, plus up to 30 s waiting for a fresh authenticator code
  const admin = `http://localhost:${process.env.E2E_PORT ?? 8123}`;

  await page.goto(`${admin}/sign-in/password`);
  await expect(
    page
      .getByRole('heading', { name: 'WURK staff sign in' })
      .or(page.getByRole('heading', { name: 'Sign in with password' })),
  ).toBeVisible();
  await page.getByLabel('Email or mobile number').fill(`ops-${testInfo.project.name}@wurk.co.za`);
  await page.getByLabel(/^Password/).fill('sunny days in durban');
  await page.getByRole('button', { name: 'Sign in' }).click();

  await expect(page.getByRole('heading', { name: 'Two-step verification' })).toBeVisible();
  // Authenticator codes are single-use. If this code was already used (e.g. on a
  // test retry within the same 30 seconds), wait for the next one.
  const codeBox = page.getByRole('group', { name: 'One-time code' }).getByRole('textbox').first();
  await codeBox.fill(totp(SECRET));
  const signedIn = await page.waitForURL(/\/dashboard$/, { timeout: 5000 }).then(
    () => true,
    () => false,
  );
  if (!signedIn) {
    await page.waitForTimeout(30_000 - (Date.now() % 30_000) + 1000);
    await codeBox.fill(totp(SECRET));
  }
  await expect(page).toHaveURL(/\/dashboard$/);
  await expect(page.getByRole('heading', { level: 1, name: 'Dashboard' })).toBeVisible();
  await expectAccessible(page);

  const handle = `e2e-${testInfo.project.name}-${Date.now().toString(36)}`;
  await page.goto(`${admin}/businesses/new`);
  await expect(page.getByRole('heading', { level: 1, name: 'New business' })).toBeVisible();
  await expectAccessible(page);
  await page.getByLabel(/^Business name/).fill(`E2E ${testInfo.project.name} Studio`);
  await page.getByLabel(/^Web address/).fill(handle);
  await page.getByLabel(/^First name/).fill('Sipho');
  await page.getByLabel(/^Email or mobile number/).fill(`${handle}@example.com`);
  await page.getByRole('button', { name: 'Create business and invite owner' }).click();
  await expect(
    page.getByRole('heading', { level: 1, name: `E2E ${testInfo.project.name} Studio` }),
  ).toBeVisible();
  await expect(page.getByText(`${handle}.wurk.test`).first()).toBeVisible();
  await expectAccessible(page);

  await page.getByRole('link', { name: 'Cash or EFT payment' }).click();
  await expect(
    page.getByRole('heading', { level: 1, name: 'Cash and bank transfers' }),
  ).toBeVisible();
  await expectAccessible(page);

  // Find it as staff would: the list is newest first, 25 a page, and setup also creates the demo sites.
  await page.goto(`${admin}/businesses?search=Glow`);
  await expect(page.getByRole('link', { name: 'Glow Salon' })).toBeVisible();
  await expectAccessible(page);

  // Who brought this business (Sprint 14.2): the business page links to its agent.
  await page.getByRole('link', { name: 'Glow Salon' }).first().click();
  await page.getByRole('link', { name: 'Agent', exact: true }).click(); // not the menu's "Agents"
  await expect(page.getByRole('heading', { level: 1, name: 'Agent' })).toBeVisible();
  await expect(page.getByLabel('Agent', { exact: true })).toBeVisible();
  await expectAccessible(page);

  // WURK's SaaS metrics (Sprint 15.4a).
  await page.goto(`${admin}/metrics`);
  await expect(page.getByRole('heading', { level: 1, name: 'Metrics' })).toBeVisible();
  await expect(page.getByLabel('Period')).toBeVisible();
  await expect(page.getByRole('link', { name: 'Download CSV' })).toHaveAttribute(
    'href',
    /\/metrics\/export\.csv\?period=/,
  );
  await expectAccessible(page);
  // "?" help (Sprint 16.1b): opens a panel for this page, with search.
  await page.getByRole('button', { name: 'Help for this page' }).click();
  await expect(page.getByRole('dialog', { name: 'Help' })).toBeVisible();
  await expect(page.getByLabel('Search help')).toBeVisible();
  await expectAccessible(page);
  await page.keyboard.press('Escape');

  // Support inbox (Sprint 16.3): views, then settings with a canned reply.
  await page.goto(`${admin}/support`);
  await expect(page.getByRole('heading', { level: 1, name: 'Support inbox' })).toBeVisible();
  await expect(page.getByRole('navigation', { name: 'Show' })).toBeVisible();
  await expectAccessible(page);
  await page.getByRole('link', { name: 'Targets and canned replies' }).click();
  await expect(page.getByRole('heading', { level: 1, name: 'Support settings' })).toBeVisible();
  const canned = page.getByRole('form', { name: 'New canned reply' });
  await canned.getByLabel('Title').fill('Reconnect payments');
  await canned.getByLabel('Reply').fill('Hi {name}, please reconnect your payment provider.');
  await canned.getByRole('button', { name: 'Add canned reply' }).click();
  await expect(page.getByRole('form', { name: 'Canned reply: Reconnect payments' })).toBeVisible();
  await expectAccessible(page);

  // Business health (Sprint 16.5): scores with reasons and next steps.
  await page.goto(`${admin}/health`);
  await expect(page.getByRole('heading', { level: 1, name: 'Business health' })).toBeVisible();
  await expect(page.getByRole('form', { name: 'Weekly digest' })).toBeVisible();
  await expectAccessible(page);

  // Watchtower (Sprint 18.0): problems, system checks and who's emailed.
  await page.goto(`${admin}/watchtower`);
  await expect(page.getByRole('heading', { level: 1, name: 'Watchtower' })).toBeVisible();
  await expectAccessible(page); // before saving: the confirmation toast sits over the filters
  const emails = page.getByRole('form', { name: 'Problem emails' });
  await emails.getByLabel('Email addresses (comma-separated, up to 5)').fill('hq@example.test');
  await emails.getByRole('button', { name: 'Save' }).click();
  await expect(page.getByText('Saved. Problem reports go to hq@example.test.')).toBeVisible();

  // System (Sprint 18.4c): databases and their migrations, backups, drills, business moves.
  await page.goto(`${admin}/system`);
  await expect(page.getByRole('heading', { level: 1, name: 'System' })).toBeVisible();
  await expect(page.getByRole('rowheader', { name: 'e2e-shard' })).toBeVisible();
  await expectAccessible(page);

  // Profitability (Sprint 15.5a): costs and a pricing "what if".
  await page.goto(`${admin}/profitability`);
  await expect(page.getByRole('heading', { level: 1, name: 'Profitability' })).toBeVisible();
  await expect(page.getByRole('form', { name: 'Costs' })).toBeVisible();
  await expect(page.getByRole('columnheader', { name: 'MRR at that price' })).toBeVisible();
  await expectAccessible(page);

  // Reconciliation (Sprint 15.5c): upload a provider's statement.
  await page.goto(`${admin}/reconciliation`);
  await expect(page.getByRole('heading', { level: 1, name: 'Reconciliation' })).toBeVisible();
  await expect(page.getByRole('form', { name: 'Upload a statement' })).toBeVisible();
  await expectAccessible(page);

  await page.goto(`${admin}/staff`);
  await expect(page.getByRole('heading', { level: 1, name: 'WURK staff' })).toBeVisible();
  await expectAccessible(page);

  await page.goto(`${admin}/packages/new`);
  await expect(page.getByRole('heading', { level: 1, name: 'New package' })).toBeVisible();
  await expectAccessible(page);
  await page.getByLabel(/^Name/).fill(`E2E ${testInfo.project.name}`);
  await page.getByLabel(/^Key/).fill(`e2e-${testInfo.project.name}-${Date.now().toString(36)}`);
  await page.getByLabel(/^Monthly price/).fill('299');
  await page.getByLabel(/^Yearly price/).fill('2990');
  await page.getByLabel('Appointments').check();
  await page.getByRole('button', { name: 'Create package' }).click();
  await expect(page.getByText('Version 1')).toBeVisible();
  await expectAccessible(page);

  await page.goto(`${admin}/packages`);
  await expect(page.getByRole('heading', { level: 1, name: 'Packages' })).toBeVisible();
  await expectAccessible(page);

  await page.goto(`${admin}/features`);
  await expect(page.getByRole('heading', { level: 1, name: 'Feature rollouts' })).toBeVisible();
  await expectAccessible(page);

  await page.goto(`${admin}/providers`);
  await expect(page.getByRole('heading', { level: 1, name: 'Providers' })).toBeVisible();
  await expectAccessible(page);

  await page.goto(`${admin}/countries`);
  await expect(page.getByRole('heading', { level: 1, name: 'Countries' })).toBeVisible();
  await expect(page.getByRole('cell', { name: 'South Africa · ZA' })).toBeVisible();
  await expectAccessible(page);

  await page.goto(`${admin}/credits/rates`);
  await expect(page.getByRole('heading', { level: 1, name: 'Credit rates' })).toBeVisible();
  await expectAccessible(page);

  await page.goto(`${admin}/security`);
  await expect(page.getByRole('heading', { level: 1, name: 'Security' })).toBeVisible();
  await expectAccessible(page);

  await page.goto(`${admin}/billing/settings`);
  await expect(page.getByRole('heading', { level: 1, name: 'Invoice settings' })).toBeVisible();
  await expect(page.getByText('These are placeholder company details.')).toBeVisible();
  // WURK's refund window (Sprint 14.4): 30 days unless the super admin changes it.
  await expect(page.getByLabel('Refund window (days after payment; 0 = no refunds)')).toHaveValue(
    '30',
  );
  await expectAccessible(page);

  await page.goto(`${admin}/billing/failed`);
  await expect(page.getByRole('heading', { level: 1, name: 'Failed payments' })).toBeVisible();
  await expectAccessible(page);

  await page.goto(`${admin}/templates`);
  await expect(page.getByRole('heading', { level: 1, name: 'Website templates' })).toBeVisible();
  await expectAccessible(page);
  await page.getByRole('link', { name: /Warm salon \(sample\)/ }).click();
  await expect(page.getByRole('heading', { level: 1, name: 'Warm salon (sample)' })).toBeVisible();
  await expectAccessible(page);
  // Sprint 113 (H-05): HQ's draft preview of a design opens (it was a blank page).
  await page.goto(`${admin}/templates/salon-hair-braids/preview`);
  await expect(page.getByText(/\(draft\)/).first()).toBeVisible();

  await page.goto(`${admin}/launch-times`);
  await expect(page.getByRole('heading', { level: 1, name: 'Time to launch' })).toBeVisible();
  await expectAccessible(page);

  await page.goto(`${admin}/settings/ai`);
  await expect(page.getByRole('heading', { level: 1, name: 'WURK AI' })).toBeVisible();
  await expectAccessible(page);
  await page.goto(`${admin}/packages`);
  await page.getByRole('link', { name: 'Edit Start' }).click();
  await expect(page.getByRole('note', { name: 'Estimated cost of these credits' })).toBeVisible();
  await expectAccessible(page);

  await page.goto(`${admin}/roles`);
  await expect(page.getByRole('heading', { level: 1, name: 'Staff roles' })).toBeVisible();
  await expectAccessible(page);

  // Payment methods: what businesses may offer, and WURK's own accounts.
  await page.goto(`${admin}/payment-methods`);
  await expect(page.getByRole('heading', { level: 1, name: 'Payment methods' })).toBeVisible();
  // The switch is WURK-wide and the desktop and phone runs can overlap (fullyParallel): only one run flips it,
  // starting from whatever state it's in, so neither undoes the other's click.
  if (testInfo.project.name === 'desktop') {
    const ozow = page.getByLabel('Businesses may offer Ozow');
    const was = await ozow.isChecked();
    await ozow.click();
    await expect(
      page.getByText(
        was ? 'Ozow is switched off for every business.' : 'Ozow can be offered by businesses.',
      ),
    ).toBeVisible();
    await ozow.click();
    await expect(
      page.getByText(
        was ? 'Ozow can be offered by businesses.' : 'Ozow is switched off for every business.',
      ),
    ).toBeVisible();
  }
  // WURK's settings are shared by the desktop and phone runs (central data): add or change, whichever applies.
  await page.getByRole('button', { name: /^(Add|Change) bank details$/ }).click();
  const eft = page.getByRole('form', { name: 'EFT / bank transfer live keys' });
  await eft
    .getByLabel('How to pay (bank, account number, branch code)')
    .fill('WURK (Pty) Ltd, FNB 62000000000');
  await eft.getByRole('button', { name: 'Save live details' }).click();
  await expect(page.getByText('EFT / bank transfer live keys saved.')).toBeVisible();
  const accepts = page.getByLabel('WURK accepts EFT / bank transfer');
  if (!(await accepts.isChecked())) {
    await accepts.click();
    await expect(page.getByText('EFT / bank transfer is on in live mode.')).toBeVisible();
  }
  await expect(accepts).toBeChecked();
  await expectAccessible(page);

  // Agents (Sprint 14.1): add one — unique per run, since desktop and phone share WURK's central data.
  await page.goto(`${admin}/agents`); // the admin's address (the default address is the business app's)
  await expect(page.getByRole('heading', { level: 1, name: 'Agents' })).toBeVisible();
  await expectAccessible(page);
  const agent = page.getByRole('form', { name: 'Add an agent' });
  const first = `Agent${testInfo.project.name}${Date.now().toString(36)}`;
  await agent.getByLabel('First name').fill(first);
  await agent.getByLabel('Last name').fill('Test');
  await agent
    .getByLabel('Phone number or email (they sign in with it)')
    .fill(`${first.toLowerCase()}@example.com`);
  await agent.getByRole('button', { name: 'Add agent' }).click();
  await expect(page.getByText('Agent added.')).toBeVisible();
  await expect(
    page
      .getByRole('list', { name: 'Agents' })
      .getByRole('listitem')
      .filter({ hasText: `${first} Test` }),
  ).toBeVisible();

  // Agent commission (Sprint 14.3): WURK-wide, so only the desktop run changes it (desktop and phone runs overlap).
  await page.goto(`${admin}/agents/commission`);
  await expect(page.getByRole('heading', { level: 1, name: 'Agent commission' })).toBeVisible();
  await expectAccessible(page);
  if (testInfo.project.name === 'desktop') {
    const rates = page.getByRole('form', { name: 'Commission percentages' });
    await rates.getByLabel('The business’s own agent (%)').fill('10');
    await rates.getByRole('button', { name: 'Save' }).click();
    await expect(
      page.getByText('Commission percentages saved. They apply to payments from now on.'),
    ).toBeVisible();
  }

  // Agent payouts (Sprint 14.5a): the preview, and (desktop only — WURK-wide) a minimum payout.
  await page.goto(`${admin}/agents/payouts`);
  await expect(page.getByRole('heading', { level: 1, name: 'Agent payouts' })).toBeVisible();
  await expect(page.getByText(/^Next batch:/)).toBeVisible();
  await expectAccessible(page);
  if (testInfo.project.name === 'desktop') {
    const minimum = page.getByRole('form', { name: 'Minimum payout' });
    await minimum.getByLabel('Minimum payout (R)').fill('100');
    await minimum.getByRole('button', { name: 'Save' }).click();
    await expect(page.getByText('Minimum payout saved.')).toBeVisible();
  }
});
