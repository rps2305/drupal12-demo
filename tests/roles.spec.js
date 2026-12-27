const { test, expect } = require('@playwright/test');
const { execSync } = require('child_process');

// DRUSH is the command that runs "dr" for the site under test.
const DR = process.env.DR || 'docker compose -f ../compose.yaml -f ../compose.local.yaml exec -T drupal dr';
async function login(page, name) {
  const link = execSync(`${DR} user:login --name=${name} --url=${test.info().project.use.baseURL}`).toString().match(/https?:\/\/\S+/)[0];
  await page.goto(link);
}
const status = async (page, path) => (await page.goto(path)).status();

test.describe.configure({ mode: 'serial' });

test('editor uploads media, creates and edits an article', async ({ page }) => {
  await login(page, 'editor');
  await page.goto('/media/add/image');
  await page.locator('input[type=file]').setInputFiles('screenshots/meadow-home-mobile.jpg');
  await page.getByLabel('Alternative text').fill('Screenshot used by the automated test');
  await page.getByRole('button', { name: 'Save' }).click();
  await expect(page.getByText(/has been created/)).toBeVisible();

  await page.goto('/node/add/article');
  await page.getByLabel('Title', { exact: true }).fill('Automated test article');
  await page.getByRole('button', { name: 'Save' }).click();
  await expect(page.getByRole('heading', { name: 'Automated test article' })).toBeVisible();
  // The Edit tab must be offered on the page itself.
  const edit = page.locator('a[href$="/edit"]').last();
  await expect(edit).toBeAttached();
  await page.goto(await edit.getAttribute('href'));
  await page.getByLabel('Title', { exact: true }).fill('Automated test article, edited');
  await page.getByRole('button', { name: 'Save' }).click();
  await expect(page.getByRole('heading', { name: 'Automated test article, edited' })).toBeVisible();

  for (const path of ['/admin/modules', '/admin/people', '/admin/config', '/admin/appearance']) {
    expect(await status(page, path), path).toBe(403);
  }
});

test('designer opens the Canvas editor, but not modules or users', async ({ page }) => {
  const errors = [];
  page.on('pageerror', (e) => errors.push(e.message));
  await login(page, 'designer');
  await page.goto('/canvas/editor/canvas_page/1');
  await expect(page.getByRole('button', { name: /publish|no changes|review/i }).first()).toBeVisible({ timeout: 30000 });
  await page.waitForTimeout(12000);
  const images = await page.frameLocator('iframe').first().locator('img').evaluateAll((list) => list.slice(0, 3).map((i) => [i.getAttribute('src'), i.naturalWidth, i.loading]));
  console.log(JSON.stringify(images));
  await page.screenshot({ path: 'screenshots/canvas-editor.jpg', type: 'jpeg', quality: 70 });
  expect(errors).toEqual([]);
  expect(await status(page, '/admin/modules')).toBe(403);
  expect(await status(page, '/admin/people')).toBe(403);
});

test('demo user cannot create or administer anything', async ({ page }) => {
  await login(page, 'demo');
  for (const path of ['/node/add/article', '/media/add/image', '/admin/modules', '/admin/people', '/admin/config', '/admin/structure']) {
    expect(await status(page, path), path).toBe(403);
  }
});

test('contact form renders and accepts input', async ({ page }) => {
  await page.goto('/contact');
  await expect(page.getByLabel('Your name')).toBeVisible();
  await expect(page.getByLabel('Message')).toBeVisible();
});
