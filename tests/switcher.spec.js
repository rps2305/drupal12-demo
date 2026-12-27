const { test, expect } = require('@playwright/test');
const theme = (page) => page.locator('link[href*="/src/theme.css"]').getAttribute('href');

test('choice persists, keeps the page, resets and stays private', async ({ page, browser, baseURL }) => {
  await page.goto('/about');
  expect(await theme(page)).toContain('mercury_meadow');
  await page.getByText('Style:').click();
  await page.getByRole('link', { name: 'Orbit' }).click();
  await expect(page).toHaveURL(/\/about\?style=orbit/);
  expect(await theme(page)).toContain('mercury_orbit');
  await page.goto('/articles');
  expect(await theme(page)).toContain('mercury_orbit');

  const other = await (await browser.newContext({ baseURL })).newPage();
  await other.goto('/articles');
  expect(await theme(other)).toContain('mercury_meadow');

  await page.getByText('Style:').click();
  await page.getByRole('link', { name: 'Default style' }).click();
  expect(await theme(page)).toContain('mercury_meadow');
  await page.goto('/about');
  expect(await theme(page)).toContain('mercury_meadow');
});

test('selector works by keyboard on a phone', async ({ page }) => {
  await page.setViewportSize({ width: 390, height: 844 });
  await page.goto('/');
  await page.locator('.d12-switcher summary').focus();
  await page.keyboard.press('Enter');
  await expect(page.getByRole('link', { name: 'Zine', exact: true })).toBeVisible();
});

test('comparison frames do not change the saved choice', async ({ page, context }) => {
  await page.goto('/theme-showcase/compare?left=zine&right=encore');
  await expect(page.locator('iframe')).toHaveCount(2);
  await expect(page.frameLocator('iframe').first().locator('link[href*="/mercury_zine/src/theme.css"]')).toHaveCount(1);
  expect((await context.cookies()).filter((c) => c.name === 'd12_style')).toHaveLength(0);
});

test('anonymous visitors cannot reach configuration', async ({ page }) => {
  for (const path of ['/admin/appearance', '/admin/config', '/admin/modules']) {
    expect((await page.goto(path)).status(), path).toBe(403);
  }
});
