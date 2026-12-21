import { test, expect } from '@playwright/test';

test('homepage loads', async ({ page }) => {
  await page.goto('/');
  await expect(page).toHaveTitle(/Espessia/);
  await expect(page.getByRole('heading', { name: /Segar & manis/i })).toBeVisible();
});

test('guided cooking game scores a decorated ice pop', async ({ page }) => {
  await page.route('**/api/menu', route => route.fulfill({
    json: {
      products: [{ id: 1, flavor_name: 'Cokelat', base_price: 6000, color_hex: '#8b4b2b', is_available: true }],
      default_products: [],
      toppings: [
        { id: 2, topping_name: 'Meses', price: 1000, color_hex: '#f2766a', category: 'topping', is_available: true },
        { id: 3, topping_name: 'Cokelat cair', price: 1000, color_hex: '#4a2511', category: 'sauce', is_available: true },
        { id: 4, topping_name: 'Wafer', price: 1000, color_hex: '#d9a25f', category: 'side', is_available: true },
      ],
    },
  }));
  await page.goto('/');
  await page.getByRole('button', { name: 'Mulai merakit' }).click();
  await expect(page.locator('#gameHud')).toBeVisible();
  await page.locator('#products .option').click();
  await expect(page.locator('#gameProgress')).toHaveText('Langkah 2 dari 4');
  const paperBounds = await page.locator('#paper').boundingBox();
  const baseBounds = await page.locator('#block').boundingBox();
  if (!paperBounds || !baseBounds) throw new Error('Selected base flavor is not visible');
  const baseSize = await page.locator('#block').evaluate(el => ({
    width: parseFloat(getComputedStyle(el).width) / el.parentElement.clientWidth,
    height: parseFloat(getComputedStyle(el).height) / el.parentElement.clientHeight,
  }));
  expect(baseSize.width).toBeGreaterThanOrEqual(0.65);
  expect(baseSize.height).toBeGreaterThanOrEqual(0.52);
  await page.locator('#toppings .option').click();
  const toppingVisual = page.locator('#sprinkles [data-remove]');
  await expect(toppingVisual).toHaveCount(1);
  const toppingBounds = await toppingVisual.boundingBox();
  if (!toppingBounds) throw new Error('Added topping is not visible');
  expect(toppingBounds.width).toBeGreaterThanOrEqual(50);
  await page.locator('#sauces .option').click();
  const sauceBounds = await page.locator('#sprinkles .sauce-art').boundingBox();
  if (!sauceBounds) throw new Error('Selected sauce is not visible');
  expect(sauceBounds.width).toBeGreaterThanOrEqual(36);

  const canvas = page.locator('#sauce');
  const iceBlock = await page.locator('#block').boundingBox();
  if (!iceBlock) throw new Error('Ice pop is not visible');
  const scoreBeforeOutsideClick = await page.locator('#gameScore').textContent();
  await page.mouse.click(paperBounds.x + 8, paperBounds.y + 8);
  await expect(page.locator('#gameScore')).toHaveText(scoreBeforeOutsideClick || '');
  await page.mouse.move(iceBlock.x + 30, iceBlock.y + iceBlock.height / 2);
  await page.mouse.down();
  await page.mouse.move(iceBlock.x + iceBlock.width - 30, iceBlock.y + iceBlock.height / 2 + 5, { steps: 4 });
  await page.mouse.up();
  const paintedPixels = await canvas.evaluate(el => {
    const data = el.getContext('2d').getImageData(0, 0, el.width, el.height).data;
    let count = 0;
    for (let index = 3; index < data.length; index += 4) {
      if (data[index] > 0) count += 1;
    }
    return count;
  });
  expect(paintedPixels).toBeGreaterThan(0);
  await expect(page.locator('#gameScore')).toHaveText('65');
  await page.locator('#sides .option').click();
  await expect(page.locator('#sprinkles .side-art[data-art="wafer"]')).toHaveCount(1);
  const sideBounds = await page.locator('#sprinkles .side-art').boundingBox();
  if (!sideBounds) throw new Error('Added side is not visible');
  expect(sideBounds.width).toBeGreaterThanOrEqual(45);
  await page.getByRole('button', { name: 'Selesai Rakit' }).click();
  await expect(page.locator('.game-rating')).toContainText('Koki Hebat!');
  await expect(page.locator('.game-rating')).toContainText('75/100');
  await page.getByRole('button', { name: 'Tambah ke Keranjang' }).click();
  await expect(page.locator('#gameScore')).toHaveText('0');
  await expect(page.locator('#gameProgress')).toHaveText('Langkah 1 dari 4');
});

test('login and API docs pages load', async ({ page }) => {
  await page.goto('/login');
  await expect(page.getByRole('heading', { name: 'Selamat datang kembali' })).toBeVisible();

  await page.goto('/api-docs');
  await expect(page).toHaveTitle(/Dokumentasi API Espessia/);
  await expect(page.locator('#swagger-ui')).toBeVisible();
});
