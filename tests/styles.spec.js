const { test, expect } = require('@playwright/test');
const AxeBuilder = require('@axe-core/playwright').default;
const fs = require('fs');

const STYLES = ['encore', 'flatpack', 'hometown', 'junction', 'meadow', 'mixdown', 'mosaic', 'orbit', 'plinth', 'tangram', 'vitrine', 'zine'];
const PAGES = ['/', '/about', '/articles', '/articles/introducing-drupal-12', '/components', '/theme-showcase', '/contact'];
const VIEWPORTS = { mobile: [390, 844], tablet: [768, 1024], desktop: [1440, 900], large: [1920, 1080] };

for (const style of STYLES) {
  test(`${style}: pages, layout, assets, accessibility`, async ({ page }) => {
    const problems = [];
    const axe = {};
    page.on('console', (m) => m.type() === 'error' && problems.push(`console ${page.url()}: ${m.text()}`));
    page.on('pageerror', (e) => problems.push(`script ${page.url()}: ${e.message}`));
    page.on('response', (r) => r.status() >= 400 && problems.push(`${r.status()} ${r.url()}`));
    await page.context().addCookies([{ name: 'd12_style', value: style, url: test.info().project.use.baseURL }]);
    for (const [name, [width, height]] of Object.entries(VIEWPORTS)) {
      await page.setViewportSize({ width, height });
      for (const path of PAGES) {
        const response = await page.goto(path, { waitUntil: 'load' });
        expect.soft(response.status(), path).toBe(200);
        expect.soft(await page.locator(`link[href*="/mercury_${style}/src/theme.css"]`).count(), `${path} theme`).toBe(1);
        const overflow = await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);
        if (overflow > 1) problems.push(`overflow ${overflow}px ${name} ${path}`);
        if (name === 'desktop' || name === 'mobile') {
          // Scroll through so lazy images load and entrance animations finish.
          await page.evaluate(async () => { for (let y = 0; y < document.body.scrollHeight; y += 600) { window.scrollTo(0, y); await new Promise((r) => setTimeout(r, 40)); } window.scrollTo(0, 0); });
          await page.waitForLoadState('networkidle');
          const broken = await page.evaluate(() => [...document.images].filter((i) => i.complete && !i.naturalWidth).map((i) => i.src));
          broken.forEach((src) => problems.push(`broken image ${path}: ${src}`));
        }
        if (name === 'desktop') {
          const result = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21aa', 'wcag22aa']).analyze();
          for (const v of result.violations) (axe[`${v.id} [${v.impact}] ${path}`] = v.nodes.slice(0, 3).map((n) => `${n.target} :: ${n.any[0]?.message || n.failureSummary}`));
        }
        if ((name === 'desktop' || name === 'mobile') && (path === '/' || path === '/components')) {
          const label = path === '/' ? 'home' : 'components';
          await page.screenshot({ path: `screenshots/${style}-${label}-${name}.jpg`, fullPage: true, type: 'jpeg', quality: 70 });
        }
      }
    }
    fs.mkdirSync('results', { recursive: true });
    fs.writeFileSync(`results/${style}.json`, JSON.stringify({ problems: [...new Set(problems)], axe }, null, 2));
    expect.soft([...new Set(problems)], 'page problems').toEqual([]);
    expect.soft(Object.keys(axe), 'accessibility violations').toEqual([]);
  });
}
