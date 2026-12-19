import { test, expect } from '@playwright/test';

test('homepage loads', async ({ page }) => {
  await page.goto('/');
  await expect(page).toHaveTitle(/Espessia/);
  await expect(page.getByRole('heading', { name: /Segar & manis/i })).toBeVisible();
});

test('login and API docs pages load', async ({ page }) => {
  await page.goto('/login');
  await expect(page.getByRole('heading', { name: 'Selamat datang kembali' })).toBeVisible();

  await page.goto('/api-docs');
  await expect(page).toHaveTitle(/Dokumentasi API Espessia/);
  await expect(page.locator('#swagger-ui')).toBeVisible();
});
