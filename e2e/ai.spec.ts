import { expect, test } from './fixtures';
import { expectAccessible, signUpBusiness } from './support';

test('an owner writes their first website with AI for free; more uses the package’s WURK AI credits', async ({
  page,
}, testInfo) => {
  test.setTimeout(90_000);
  const handle = await signUpBusiness(page, testInfo, 'ai'); // Start: WURK AI included (Sprint 28.2)
  await page.goto(`/${handle}/website/ai`);
  await expect(
    page.getByRole('heading', { level: 1, name: 'Write your website with AI' }),
  ).toBeVisible();
  await expectAccessible(page);

  await page
    .getByLabel('What do you do?')
    .fill('Braids and natural hair care for women and children.');
  await page.getByRole('button', { name: 'Write my website' }).click();
  const dialog = page.getByRole('dialog', { name: 'Write my website?' });
  await expect(dialog.getByText('Free — your first one is on us.')).toBeVisible();
  await expectAccessible(page);
  await dialog.getByRole('button', { name: 'Go ahead' }).click();
  await expect(page.getByText(/WURK AI wrote \d+ pages?/)).toBeVisible();

  // The free one is used; every package includes WURK AI (28.2), so the next one is paid from credits, not refused.
  await page.goto(`/${handle}/website/ai`);
  await page.getByLabel('What do you do?').fill('Braids and natural hair care.');
  await page.getByRole('button', { name: 'Write my website' }).click();
  const again = page.getByRole('dialog', { name: 'Write my website?' });
  await expect(again).toBeVisible();
  await expect(again.getByText('Free — your first one is on us.')).toHaveCount(0);
  await expect(again.getByText('WURK AI isn’t included in your package.')).toHaveCount(0);
});

test('an owner asks "Ask WURK" from any back-office page (Sprint 16.2)', async ({
  page,
}, testInfo) => {
  test.setTimeout(90_000);
  const handle = await signUpBusiness(page, testInfo, 'ask');
  await page.goto(`/${handle}/website/ai`);
  await page.getByRole('button', { name: 'Ask WURK', exact: true }).click();
  const panel = page.getByRole('dialog', { name: 'Ask WURK' });
  await expect(panel.getByRole('list', { name: 'Things you can ask' })).toBeVisible();
  await expectAccessible(page);
  await panel.getByRole('button', { name: 'How do I add a team member?' }).click();
  // No AI provider in this environment: the simulated one gives no answer, so the assistant says so honestly.
  await expect(
    panel.getByText(/help articles should answer that|couldn’t find an answer/),
  ).toBeVisible();
  await expect(panel.getByText('49 of 50 free questions left this month')).toBeVisible();
  await expectAccessible(page);
});
