import { test, expect, login, theme } from './helpers.js';

test('approved representative compositions @visual', async ({ page }, testInfo) => {
    test.skip(testInfo.project.name !== 'chromium', 'One OS/browser owns visual baselines.');
    await page.goto('/?lang=es');
    await expect(page).toHaveScreenshot('home-es.png', { fullPage: true });
    await login(page, 'user', 'es');
    await theme(page, 'dark');
    await page.goto('/');
    await expect(page).toHaveScreenshot('portal-dark-es.png', { fullPage: true });
    await page.setViewportSize({ width: 390, height: 844 });
    await theme(page, 'glass');
    await page.reload();
    await expect(page).toHaveScreenshot('portal-glass-mobile.png', { fullPage: true });
});
