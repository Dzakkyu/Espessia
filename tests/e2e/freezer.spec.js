import { test, expect } from '@playwright/test';

test('seller can open freezer monitoring dashboard', async ({ page }) => {
  await page.goto('/login');
  await page.locator('#email').fill('admin@espessia.com');
  await page.locator('#password').fill('admin123');
  await page.locator('#authSubmit').click();
  await page.waitForURL(/\/admin\/dashboard|\/$/);

  await page.goto('/admin/dashboard');
  const statIcons = page.locator('#page-overview .stat-ico');
  await expect(statIcons).toHaveCount(4);
  const iconStyles = await statIcons.evaluateAll(elements => elements.map(element => ({
    width: element.getBoundingClientRect().width,
    image: getComputedStyle(element, '::before').backgroundImage,
  })));
  expect(iconStyles.every(icon => icon.width >= 56)).toBe(true);
  expect(iconStyles.map(icon => icon.image)).toEqual(expect.arrayContaining([
    expect.stringContaining('revenue.svg'),
    expect.stringContaining('orders.svg'),
    expect.stringContaining('flavor.svg'),
    expect.stringContaining('add-ons.svg'),
  ]));
  await page.getByRole('button', { name: 'Freezer Box' }).click();

  await expect(page.getByRole('heading', { name: 'Freezer Box' })).toBeVisible();
  await expect(page.getByText('Monitoring ESP32')).toBeVisible();
  await expect(page.getByText('Kontrol Peltier')).toBeVisible();
  await expect(page.locator('#freezerDeviceSelect')).toBeVisible();
});
