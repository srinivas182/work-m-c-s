import AxeBuilder from '@axe-core/playwright';
import { expect, test, type Page } from './fixtures';

const site = `http://wurk.test:${process.env.E2E_PORT ?? 8123}`;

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

test('the marketing site is accessible and shows live prices, VAT included (Sprint 28)', async ({
  page,
}, testInfo) => {
  await page.goto(`${site}/`);
  await expect(
    page.getByRole('heading', { level: 1, name: /(Run your|More customers for your)/ }),
  ).toBeVisible();
  await expectAccessible(page);

  // The hero turns through the industries; choosing one stops it there.
  await page.getByRole('button', { name: 'Mechanics' }).click();
  await expect(page.getByRole('heading', { level: 1 })).toContainText('workshop');
  await expect(page.getByRole('link', { name: /Start free for workshops/ })).toHaveAttribute(
    'href',
    /industry=car-mechanics/,
  );

  if (testInfo.project.name === 'desktop') {
    // The Industries menu: grouped, searchable, and remembered for sign-up.
    await page.getByRole('button', { name: 'Industries', exact: true }).click();
    const menu = page.getByRole('region', { name: 'Industries', exact: true });
    await menu.getByPlaceholder(/Find your kind of business/).fill('braid');
    await expect(menu.getByRole('link', { name: /^Salons/ }).first()).toBeVisible();
    await expectAccessible(page);
    await page.keyboard.press('Escape');
    await expect(menu).toBeHidden();
  } else {
    // On a phone, the menu button opens every industry and the pages.
    await page.getByRole('button', { name: 'Open menu' }).click();
    // Dec 2026: industries sit in the same six groups as the desktop menu; a group opens to its industries.
    const phoneMenu = page.getByRole('navigation', { name: 'Menu' });
    await expect(phoneMenu.getByRole('link', { name: 'Creators' })).toBeVisible();
    await phoneMenu.getByText('Car & home services').click();
    await expect(phoneMenu.getByRole('link', { name: /^Mechanics/ })).toBeVisible();
    await expectAccessible(page);
  }

  await page.goto(`${site}/pricing`);
  const start = page.getByRole('region', { name: /^Start/ });
  await expect(start.getByText('R299', { exact: true })).toBeVisible();
  await expect(start.getByText('About R10 a day · incl. VAT')).toBeVisible();
  await expect(start.getByText('Your whole team, no per-staff fees')).toBeVisible();
  await expect(page.getByRole('region', { name: /^Grow/ }).getByText('Most popular')).toBeVisible();
  await page.getByRole('radio', { name: /Yearly/ }).click();
  await expect(start.getByText('R2 990', { exact: true })).toBeVisible();
  await expectAccessible(page);

  for (const path of [
    '/faq',
    '/contact',
    '/legal/terms',
    '/legal/privacy',
    '/trust',
    '/security',
    '/accessibility',
  ]) {
    await page.goto(`${site}${path}`);
    await expect(page.getByRole('heading', { level: 1 })).toBeVisible();
    await expect(page.getByRole('complementary', { name: 'Credit' })).toBeVisible();
    await expectAccessible(page);
  }
});

test('each industry has its own page, linked from the menu (Sprint 29)', async ({ page }) => {
  await page.goto(`${site}/salons`);
  await expect(
    page.getByRole('heading', {
      level: 1,
      name: 'Fill every chair without answering the phone all day.',
    }),
  ).toBeVisible();
  await expect(page.getByRole('link', { name: /Start free for salons/ }).first()).toHaveAttribute(
    'href',
    /industry=salon-beauty/,
  );
  await expect(page.getByRole('link', { name: /Use this design/ }).first()).toHaveAttribute(
    'href',
    /template=/,
  );
  await expectAccessible(page);

  await page.getByRole('link', { name: 'Barbers' }).last().click();
  await expect(page).toHaveURL(/\/barbers$/);
  await expect(page.getByRole('heading', { level: 1 })).toBeVisible();
  await expectAccessible(page);
});
