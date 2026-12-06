import { expect, test } from './fixtures';
import { expectAccessible, signUpBusiness } from './support';

// Sprint 80: Easy edit — the page as visitors see it; tap the words to change them, edit a section, publish; and
// "Check my site", with a fix for each thing.
test('an owner taps the words on their page to change them, edits a section, and publishes — on a phone or a laptop', async ({
  page,
}, testInfo) => {
  test.setTimeout(90_000);
  const handle = await signUpBusiness(page, testInfo, 'easy');

  await page.goto(`/${handle}/website/pages`);
  await page.getByRole('button', { name: 'Add page' }).click();
  await page.getByLabel(/^Page title/).fill('Specials');
  await page.getByRole('dialog').getByRole('button', { name: 'Add page' }).click();
  await page.getByRole('link', { name: 'Edit Specials', exact: true }).click();
  await expect(page).toHaveURL(/\/website\/easy\//);
  await expect(page.getByRole('status')).toHaveText('Saved');
  await expectAccessible(page);
  if (process.env.EASY_SHOTS)
    await page.screenshot({
      path: `${process.env.EASY_SHOTS}/easy-${testInfo.project.name}-1.png`,
    });

  // Tap the heading, change it.
  await page.getByRole('button', { name: 'Change Heading: Specials' }).click();
  const sheet = page.getByRole('dialog', { name: 'Heading' });
  await sheet.getByRole('textbox').fill('December specials');
  if (process.env.EASY_SHOTS)
    await page.screenshot({
      path: `${process.env.EASY_SHOTS}/easy-${testInfo.project.name}-2.png`,
    });
  await sheet.getByRole('button', { name: 'Save' }).click();
  await expect(
    page.getByRole('button', { name: 'Change Heading: December specials' }),
  ).toBeVisible();
  await expect(page.getByRole('status')).toHaveText('Saved');

  // Add a section after it, fill it in from its form.
  await page.getByRole('button', { name: 'Add a section here' }).first().click();
  await page
    .getByRole('dialog', { name: 'Add a section' })
    .getByRole('button', { name: /^Questions and answers|^FAQ|^Questions/ })
    .first()
    .click();
  const form = page.getByRole('dialog').last();
  await expect(form).toBeVisible();
  await expectAccessible(page);
  if (process.env.EASY_SHOTS)
    await page.screenshot({
      path: `${process.env.EASY_SHOTS}/easy-${testInfo.project.name}-3.png`,
    });
  await form.getByRole('button', { name: 'Done' }).click();
  await expect(page.getByRole('status')).toHaveText('Saved');

  // Publish; it's live.
  await page.getByRole('button', { name: 'Publish' }).click();
  await expect(page.getByRole('link', { name: /Live/ })).toBeVisible();

  // Check my site: what's missing, each with a fix.
  await page.getByRole('button', { name: 'Check my site' }).click();
  const check = page.getByRole('dialog', { name: 'Check my site' });
  await expect(
    check.getByText(/Your website is \d+% ready|Your website looks ready/),
  ).toBeVisible();
  await expectAccessible(page);
});
