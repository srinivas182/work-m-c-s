import { expect, test } from './fixtures';
import { expectAccessible, signUpBusiness } from './support';

/*
 * Jobs (Sprints 103–106) end to end at a workshop: a job card, a quote the customer approves on their link (no login),
 * the job moving on, and the team's note saved with no signal and sent once it's back.
 */
test('a workshop job: quote, the customer approves part of it on their link, and a note sent after no signal', async ({
  page,
  context,
}, testInfo) => {
  test.setTimeout(150_000);
  const handle = await signUpBusiness(page, testInfo, 'jobs', {
    category: 'Car mechanics',
    design: 'Mechanic & car service', // Sprint 133g: the rebuilt workshop design
  });

  // Jobs are on for a workshop: it's in the menu.
  await page.goto(`/${handle}/jobs`);
  await expect(page.getByRole('heading', { level: 1, name: 'Jobs' })).toBeVisible();
  await page.getByRole('link', { name: 'New job' }).click();
  await page.getByLabel(/^Customer’s name/).fill('Lerato Dube');
  await page.getByLabel('Mobile number').fill('082 555 1234');
  await page.getByLabel(/^What’s it on\?/).fill('VW Polo 2016');
  await page.getByLabel('Registration (if a vehicle)').fill('CA 123-456');
  await page.getByLabel(/^What needs doing\?/).fill('Brakes squeal when stopping');
  await page.getByRole('button', { name: 'Create job' }).click();
  await expect(page.getByRole('heading', { level: 1, name: 'VW Polo 2016' })).toBeVisible();
  await expectAccessible(page);

  // The quote: two lines, sent.
  const lines: [string, string][] = [
    ['Front brake pads', '850'],
    ['Skim discs', '400'],
  ];
  for (const [what, price] of lines) {
    await page.getByLabel('Description').fill(what);
    await page.getByLabel('Price each (R)').fill(price);
    await page.getByRole('button', { name: 'Add', exact: true }).click();
    await expect(page.getByRole('listitem').filter({ hasText: what })).toBeVisible();
  }
  await page.getByRole('button', { name: 'Send quote to the customer' }).click();
  await expect(page.getByText('Quote waiting for the customer')).toBeVisible();

  // The customer's link, as they'd get it in their message.
  await context.grantPermissions(['clipboard-read', 'clipboard-write']);
  await page.getByRole('button', { name: /Copy the customer’s link/ }).click();
  await expect(page.getByRole('button', { name: /Copied/ })).toBeVisible();
  const link = await page.evaluate(() => navigator.clipboard.readText());
  const customer = await context.newPage();
  await customer.goto(link);
  await expect(customer.getByRole('heading', { level: 1, name: 'VW Polo 2016' })).toBeVisible();
  await customer.getByRole('checkbox', { name: /Skim discs/ }).uncheck();
  await customer.getByRole('button', { name: 'Approve' }).click();
  await expect(customer.getByRole('status')).toContainText('approved');
  await expectAccessible(customer);
  await customer.close();

  await page.reload();
  await expect(page.getByText('Partly approved')).toBeVisible();

  // No signal on the workshop floor: the note waits on the phone and is sent once.
  await context.setOffline(true);
  await page.getByRole('checkbox', { name: 'Send to the customer' }).uncheck();
  await page.getByLabel('Note for the team').fill('Pads ordered, no signal in the pit');
  await page.getByRole('button', { name: 'Save note' }).click();
  await expect(page.getByText(/1 waiting to send: Job message or note/)).toBeVisible();
  await context.setOffline(false);
  await expect(page.getByText(/waiting to send/)).toHaveCount(0, { timeout: 15_000 });
  await page.reload();
  await expect(page.getByText('Pads ordered, no signal in the pit')).toHaveCount(1);

  // Sprint 113 (W-12/T-06): a stage moved with no signal shows at once, waits on the phone, and is sent once.
  const move = page.getByRole('button', { name: /^Move to: / });
  const next = (
    ((await move.textContent()) ?? '').replace(/^Move to: /, '').split(' · ')[0] ?? ''
  ).trim();
  await context.setOffline(true);
  await move.click();
  await expect(page.getByText('Saved on this phone — sends when there’s signal')).toBeVisible();
  await context.setOffline(false);
  await expect(page.getByText(/waiting to send/)).toHaveCount(0, { timeout: 15_000 });
  await page.reload();
  await expect(page.getByText(next, { exact: true }).first()).toBeVisible();
  await expect(page.getByText('Saved on this phone — sends when there’s signal')).toHaveCount(0);
});
