import { expect, test } from './fixtures';
import { expectAccessible, signUpBusiness } from './support';

test('an owner sets up a service, their hours and time off', async ({ page }, testInfo) => {
  test.setTimeout(90_000);
  const handle = await signUpBusiness(page, testInfo, 'bookings'); // Start includes bookings

  await page.goto(`/${handle}/bookings/settings`);
  await expect(page.getByRole('heading', { level: 1, name: 'Booking settings' })).toBeVisible();
  await expectAccessible(page);

  // A new business starts with its design's sample services (Sprint 70); adding another opens the form.
  const addButton = page.getByRole('button', { name: 'Add a service' });
  if (await addButton.isVisible()) await addButton.click();
  const add = page.getByRole('form', { name: 'Add a service' });
  await add.getByLabel('Name').fill('Knotless braids');
  await add.getByLabel('Length (minutes)').fill('60');
  await add.getByLabel('Buffer after (minutes)').fill('15');
  await add.getByLabel('Price (R)').fill('450');
  await add.getByRole('button', { name: 'Save service' }).click();
  await expect(page.getByText('Service saved.')).toBeVisible();
  await expect(page.getByText(/60 min \+ 15 min after · R450/)).toBeVisible();

  const hours = page.getByRole('region', { name: /’s hours$/ }).first();
  const monday = hours.getByRole('checkbox', { name: 'Monday' });
  if (!(await monday.isChecked())) await monday.click(); // the design's sample hours may already open Mondays (70)
  await expect(hours.getByLabel('Monday start 1')).toHaveValue(/^\d\d:\d\d$/);
  await hours.getByRole('button', { name: /^Save .*’s hours$/ }).click();
  await expect(page.getByText('Hours saved.')).toBeVisible();

  const off = page.getByRole('form', { name: 'Add time off' });
  await off.getByLabel('From').fill('2027-04-27T00:00');
  await off.getByLabel('Until').fill('2027-04-28T00:00');
  await off.getByLabel('Reason (optional)').fill('Freedom Day');
  await off.getByRole('button', { name: 'Add time off' }).click();
  await expect(page.getByText(/Everyone · .* · Freedom Day/)).toBeVisible();

  // Before WURK switches on payments, owners are told plainly; the policy can still be set.
  await expect(page.getByRole('link', { name: 'Settings → How customers pay' })).toBeVisible(); // deposits use the business’s own PayFast or Yoco
  const policy = page.getByRole('form', { name: 'Cancellation policy' });
  await policy.getByLabel('Free cancellation until (hours before)').fill('48');
  await policy.getByRole('button', { name: 'Save policy' }).click();
  await expect(page.getByText('Cancellation policy saved.')).toBeVisible();

  const messages = page.getByRole('form', { name: 'Confirmations and reminders' });
  await expect(messages.getByRole('radio', { name: /Email — Free\./ })).toBeChecked();
  await messages.getByRole('checkbox', { name: '2 hours before' }).click();
  await messages.getByRole('button', { name: 'Save message settings' }).click();
  await expect(page.getByText('Message settings saved.')).toBeVisible();

  // Meeting links: pasted per person, with a default for the whole business (no account connections offered).
  const links = page.getByRole('form', { name: 'Meeting links' });
  await expect(page.getByText(/turn on the waiting room in Zoom/)).toBeVisible();
  await expect(page.getByRole('link', { name: /Or connect/ })).toHaveCount(0);
  await links
    .getByLabel('For the whole business (optional)')
    .fill('https://meet.google.com/our-room');
  await links.getByRole('button', { name: 'Save meeting links' }).click();
  await expect(page.getByText('Meeting links saved.')).toBeVisible();
  await expectAccessible(page);
});
