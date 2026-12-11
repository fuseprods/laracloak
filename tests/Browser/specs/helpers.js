import { expect, test as base } from '@playwright/test';

export const test = base.extend({
    page: async ({ page }, use) => {
        const failures = [];
        const isAsset = request => ['stylesheet', 'script', 'image', 'font'].includes(request.resourceType());
        page.on('pageerror', error => failures.push(error.message));
        page.on('response', response => {
            if (response.status() >= 400 && isAsset(response.request())) failures.push(`Asset ${response.status()}: ${response.url()}`);
        });
        page.on('requestfailed', request => {
            const reason = request.failure()?.errorText || 'unknown error';
            // Browsers report cancelled requests during navigation and other interruptions.
            if (isAsset(request) && !/^(net::ERR_ABORTED|NS_BINDING_ABORTED|cancelled)$/i.test(reason)) {
                failures.push(`Asset request failed (${reason}): ${request.url()}`);
            }
        });
        await use(page);
        expect(failures, 'Browser exceptions and failed assets').toEqual([]);
    },
});
export { expect };

export async function login(page, role = 'admin', locale = 'en') {
    await page.goto(`/login?lang=${locale}`);
    await page.locator('#email').fill(`${role}@example.test`);
    await page.locator('#password').fill('browser-fixture-password');
    await page.locator('form button[type=submit]').click();
    await expect(page).toHaveURL(/\/$/);
    // Profile preferences take precedence over a guest session's locale.
    await page.goto(`/?lang=${locale}`);
}

export async function theme(page, value) {
    const result = await page.evaluate(async theme => {
        const response = await fetch('/front/theme/update', {
            method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
            body: JSON.stringify({ theme }),
        });
        return response.status;
    }, value);
    expect(result).toBe(200);
}

export async function noOverflow(page) {
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1), 'Page must fit viewport').toBe(true);
}
