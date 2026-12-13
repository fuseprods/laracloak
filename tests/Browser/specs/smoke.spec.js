import { test, expect, login, theme, noOverflow } from './helpers.js';

test('public home, bilingual copy, login and cloak 404', async ({ page }) => {
    for (const locale of ['en', 'es']) {
        await page.goto(`/?lang=${locale}`);
        await expect(page.locator('h1')).toBeVisible();
        await expect(page.locator('footer')).toContainText('© 2026 Laracloak.');
        await noOverflow(page);
        await page.goto(`/login?lang=${locale}`);
        await expect(page.locator('#email')).toBeVisible();
        await expect(page.locator('#email')).toHaveAccessibleName(/email|correo/i);
    }
    const response = await page.goto('/missing-browser-fixture');
    expect(response.status()).toBe(404);
    await expect(page.locator('.error-page')).toBeVisible();
});

for (const role of ['admin', 'editor', 'user']) {
    test(`${role} uses real login, portal, profile and permitted screens`, async ({ page }) => {
        await login(page, role);
        const screens = ['/', '/profile', '/front/fixture-form', '/front/fixture-dashboard'];
        if (role !== 'user') screens.push('/panel', '/panel/forms', '/panel/dashboards', '/panel/credentials', '/panel/forms/create', '/panel/dashboards/create');
        if (role === 'admin') screens.push('/panel/users', '/panel/users/create', '/panel/groups', '/panel/groups/create', '/panel/categories', '/panel/categories/create');
        for (const path of screens) {
            const response = await page.goto(path);
            expect(response.status(), path).toBe(200);
            await expect(page.locator('main')).toBeVisible();
            await noOverflow(page);
        }
        if (role === 'editor') {
            expect((await page.goto('/panel/users')).status()).toBe(403);
        }
        expect((await page.goto('/front/fixture-draft')).status()).toBe(404);
    });
}

test('portal remains responsive in all themes and both languages', async ({ page }) => {
    await login(page, 'user');
    for (const mode of ['light', 'dark', 'glass']) {
        await theme(page, mode);
        for (const locale of ['en', 'es']) {
            await page.goto(`/?lang=${locale}`);
            for (const width of [320, 390, 768, 1024, 1440]) {
                await page.setViewportSize({ width, height: 1000 });
                await noOverflow(page);
                await expect(page.locator('h1')).toBeVisible();
            }
        }
    }
});

test('editor and profile screens fit representative narrow and wide viewports', async ({ page }) => {
    await login(page, 'editor');
    for (const [path, locale, mode] of [
        ['/profile', 'en', 'light'],
        ['/panel/forms/create', 'es', 'dark'],
        ['/panel/dashboards/create', 'en', 'glass'],
    ]) {
        await theme(page, mode);
        await page.goto(`${path}?lang=${locale}`);
        await expect(page.locator('html')).toHaveClass(new RegExp(`\\btheme-${mode}\\b`));
        await expect(page.locator('html')).toHaveAttribute('lang', locale);
        for (const width of [320, 390, 768, 1024, 1440]) {
            await page.setViewportSize({ width, height: 1000 });
            await expect(page.locator('main')).toBeVisible();
            await noOverflow(page);
        }
    }
});

test('empty table and leaderboard states are localized in the published dashboard', async ({ page }) => {
    await login(page, 'user');
    for (const [locale, label] of [['es', 'No hay datos disponibles'], ['en', 'No data available']]) {
        await page.goto(`/front/fixture-dashboard?lang=${locale}`);
        for (const type of ['table', 'leaderboard']) {
            await expect(page.locator(`[data-widget-type="${type}"] .widget-body`)).toHaveText(label);
        }
        await expect(page.locator('canvas').first()).toBeVisible();
    }
});

test('published form submits through the Laravel proxy using a deterministic upstream', async ({ page }) => {
    await login(page, 'user');
    await page.goto('/front/fixture-form');
    await page.locator('[name=lot]').fill('LOT-128');
    await page.locator('[name=notes]').fill('<strong>One</strong> &amp; two');
    const sent = page.waitForRequest('**/front/fixture-form/action');
    await page.locator('#submit-btn').click();
    expect((await sent).postDataJSON()).not.toHaveProperty('attachment');
    await expect(page.locator('#form-success')).toHaveText('One & two');
    await expect(page.locator('#form-success strong')).toHaveCount(0);
});

test('published form blocks active content and dangerous attachment extensions', async ({ page }) => {
    await login(page, 'user');
    await page.goto('/front/fixture-form');
    await page.locator('[name=lot]').fill('LOT-128');
    await page.locator('[name=notes]').fill('<script>fictional text</script>');
    const submit = async () => {
        const rejected = page.waitForResponse('**/front/fixture-form/action');
        await page.locator('#submit-btn').click();
        expect((await rejected).status()).toBe(422);
        await expect(page.getByRole('alert')).toContainText('Review the fields and attachments.');
        await expect(page.locator('#form-success')).toBeHidden();
    };
    await submit();
    await page.locator('[name=notes]').fill('Plain text');
    await page.locator('[name=attachment]').setInputFiles({
        name: 'blocked.PhP', mimeType: 'text/plain', buffer: Buffer.from('Fixture'),
    });
    await submit();
});

test('required ratings block submission, accept keyboard input and reset after success', async ({ page }) => {
    await login(page, 'admin', 'es');
    await page.goto('/front/fixture-ratings');
    const submit = page.locator('#submit-btn');
    const hint = 'Elige una valoración de 1 a 5 estrellas.';
    const submissions = [];
    page.on('request', request => {
        if (request.url().endsWith('/front/fixture-ratings/action')) submissions.push(request.postDataJSON());
    });

    await expect(page.getByText(hint)).toBeHidden();
    await submit.click();
    await expect(page.getByText(hint)).toBeVisible();
    const quality = page.getByRole('group', { name: 'Quality' });
    const first = quality.getByRole('radio', { name: '1 estrella' });
    await expect(first).toBeFocused();
    await expect(first).toHaveAccessibleDescription(hint);
    expect(submissions).toEqual([]);

    await page.keyboard.press('Space');
    await page.keyboard.press('ArrowRight');
    const second = quality.getByRole('radio', { name: '2 estrellas' });
    await expect(second).toBeChecked();
    await expect(page.getByText(hint)).toBeHidden();
    await submit.click();
    const lot = page.locator('[name=lot]');
    await expect(lot).toBeFocused();
    expect(submissions).toEqual([]);
    await lot.fill('A');
    await submit.click();
    await expect(page.locator('#form-success')).toBeVisible();
    expect(submissions).toEqual([{ quality: '2', lot: 'A' }]);
    await expect(second).not.toBeChecked();
    await expect(page.getByText(hint)).toBeHidden();
});

test('optional stars remain selected while correcting a required rating', async ({ page }) => {
    await login(page, 'admin');
    await page.goto('/front/fixture-ratings');
    await page.setViewportSize({ width: 320, height: 800 });
    const optional = page.getByRole('group', { name: 'Service' }).getByRole('radio', { name: '5 stars' });
    const target = await optional.boundingBox();
    expect(Math.min(target.width, target.height)).toBeGreaterThanOrEqual(24);
    await page.locator('[name=lot]').fill('B');
    await optional.click();
    await page.locator('#submit-btn').click();
    await expect(page.getByText('Choose a rating from 1 to 5 stars.')).toBeVisible();
    await noOverflow(page);
    await expect(optional).toBeChecked();
    await page.getByRole('group', { name: 'Quality' }).getByRole('radio', { name: '1 star' }).click();
    const sent = page.waitForRequest('**/front/fixture-ratings/action');
    await page.locator('#submit-btn').click();
    expect((await sent).postDataJSON()).toEqual({ quality: '1', service: '5', lot: 'B' });
    await expect(page.locator('#form-success')).toBeVisible();
});

test('published form rejects invalid choices and accepts a corrected multipart submission', async ({ page }) => {
    await login(page, 'user', 'es');
    await page.goto('/front/fixture-form');
    await page.locator('[name=lot]').fill('LOT-128');
    const attachment = page.locator('[name=attachment]');
    expect(await attachment.getAttribute('accept')).toBeNull();
    await expect(page.getByText('Hasta 5 MiB por archivo. Se bloquean las extensiones peligrosas.')).toBeVisible();
    const filename = 'ACME_Área 02 [v2.1].CSV';
    await attachment.setInputFiles({
        name: filename, mimeType: 'text/csv', buffer: Buffer.from('Fixture'),
    });
    const select = page.locator('[name=priority]');
    await select.evaluate(element => element.add(new Option('Unknown', 'unknown', true, true)));
    const rejected = page.waitForResponse('**/front/fixture-form/action');
    await page.locator('#submit-btn').click();
    expect((await rejected).status()).toBe(422);
    await expect(page.getByRole('alert')).toContainText('Revisa los campos y adjuntos.');
    await expect(page.locator('[name=lot]')).toHaveValue('LOT-128');
    await select.selectOption('Normal');
    const sent = page.waitForRequest('**/front/fixture-form/action');
    await page.locator('#submit-btn').click();
    expect((await sent).headers()['content-type']).toContain('multipart/form-data');
    await expect(page.locator('#form-success')).toHaveText(filename);
    await expect(page.locator('#form-error')).toBeHidden();
});

test('search dialog centres, dismisses outside and with Escape, restores focus', async ({ page }) => {
    await login(page);
    await page.goto('/panel');
    const open = page.locator('[data-open-search]');
    const dialog = page.locator('[data-navigation-search]');
    await open.click();
    await expect(dialog).toBeVisible();
    const box = await dialog.boundingBox();
    const viewport = page.viewportSize();
    expect(Math.abs(box.x + box.width / 2 - viewport.width / 2)).toBeLessThan(2);
    expect(Math.abs(box.y + box.height / 2 - viewport.height / 2)).toBeLessThan(2);
    await dialog.locator('input').click();
    await expect(dialog).toBeVisible();
    await page.keyboard.press('Escape');
    await expect(dialog).not.toBeVisible();
    await expect(open).toBeFocused();
    await open.click();
    await page.mouse.click(2, 2);
    await expect(dialog).not.toBeVisible();
    await expect(open).toBeFocused();
});
