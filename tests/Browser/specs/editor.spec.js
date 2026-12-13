import { test, expect, login } from './helpers.js';

async function openEditor(page, locale = 'en') {
    await login(page, 'editor', locale);
    await page.goto('/panel/dashboards');
    await page.locator('a[href$="/edit"]').first().click();
    await expect(page.locator('.pb-workspace')).toBeVisible();
    await page.locator('[data-test-connection]').click();
    await expect(page.locator('[data-test-status]')).toContainText('HTTP 200');
}

test('schema assignment, native drag and drop, layout picker, preview and JSON round trip', async ({ page }, testInfo) => {
    await openEditor(page);
    const expand = page.locator('.pb-schema-toggle[data-path="qc"]');
    if (await expand.count() && !await expand.evaluate(node => node.classList.contains('is-expanded'))) await expand.click();
    const field = page.locator('[data-field="qc.total"]').first();
    await expect(field).toBeVisible();
    await page.locator('.pb-cell-select').nth(2).click();
    await field.click();
    await expect(page.locator('.pb-cell-select').nth(2)).toContainText('qc.total');
    if (testInfo.project.name !== 'touch') {
        await field.dragTo(page.locator('.pb-widget').first());
        await expect(page.locator('.pb-cell-select').first()).toContainText('qc.total');
    }
    await page.locator('.pb-structure-btn').first().click();
    await expect(page.locator('dialog[open]')).toBeVisible();
    await page.locator('.pb-col-opt[data-cols="2"]').click();
    await page.locator('.pb-pattern-opt[data-layout="1fr 2fr"]').first().click();
    await expect(page.locator('dialog[open]')).toHaveCount(0);
    const cells = page.locator('.pb-row').first().locator('.pb-widget');
    await expect(cells).toHaveCount(2);
    await expect(cells.first()).toContainText(testInfo.project.name === 'touch' ? 'qc.series' : 'qc.total');
    await expect(cells.nth(1)).toContainText('qc.total');
    await expect(cells.first()).toContainText('Weekly lots');
    await expect(cells.nth(1)).toContainText('Total lots');
    if (testInfo.project.name !== 'touch') {
        const firstBox = await cells.first().boundingBox();
        const secondBox = await cells.nth(1).boundingBox();
        expect(secondBox.width / firstBox.width).toBeGreaterThan(1.7);
    }
    await page.locator('[data-pb-preview]').click();
    await expect(page.locator('dialog.pb-preview')).toContainText('128');
    await page.keyboard.press('Escape');
    await expect(page.locator('[data-pb-preview]')).toBeFocused();
    await page.locator('[data-toggle-dashboard-json]').click();
    const json = page.locator('textarea[name=config]');
    const before = JSON.parse(await json.inputValue());
    expect(before.widgets[0].layout).toBe('1fr 2fr');
    await json.fill(JSON.stringify({ ...before, title: 'Round trip title' }));
    await page.locator('[data-toggle-dashboard-json]').click();
    await expect(page.locator('#pb-title')).toHaveValue('Round trip title');
    await page.locator('[data-toggle-dashboard-json]').click();
    expect(JSON.parse(await json.inputValue()).widgets).toEqual(before.widgets);
});

test('form editor retains visual changes through a JSON round trip', async ({ page }) => {
    await login(page, 'editor');
    await page.goto('/panel/forms');
    await page.locator('tr').filter({ has: page.getByText('fixture-form', { exact: true }) }).locator('a[href$="/edit"]').click();
    await expect(page.locator('.pb-workspace')).toBeVisible();
    await page.locator('#pb-title').fill('Inspection request updated');
    await page.locator('[data-toggle-dashboard-json]').click();
    const json = page.locator('textarea[name=config]');
    const config = JSON.parse(await json.inputValue());
    expect(config.title).toBe('Inspection request updated');
    expect(config.fields.filter(field => field.type !== 'break').map(field => field.name)).toEqual(['lot', 'notes', 'priority', 'attachment']);
    await json.fill(JSON.stringify({ ...config, description: 'Updated fictional description' }));
    await page.locator('[data-toggle-dashboard-json]').click();
    await expect(page.locator('#pb-description')).toHaveValue('Updated fictional description');
    await page.locator('[data-toggle-dashboard-json]').click();
    expect(JSON.parse(await json.inputValue()).fields).toEqual(config.fields);
});

test('editor handles an oversized diagnostic response and can retry', async ({ page }) => {
    await openEditor(page, 'es');
    const destination = page.locator('[name=destination_url]');
    const original = await destination.inputValue();
    const testConnection = page.locator('[data-test-connection]');
    const status = page.locator('[data-test-status]');
    const schema = page.locator('.pb-schema-toggle[data-path="qc"]');
    await expect(schema).toBeVisible();
    await destination.fill('https://service.example.test/oversize');
    await testConnection.click();
    await expect(status).toHaveText('La prueba de conexión ha fallado.');
    await expect(schema).toHaveCount(0);
    await destination.fill(original);
    await testConnection.click();
    await expect(status).toContainText('HTTP 200');
    await expect(schema).toBeVisible();
});

test('form editor saves a changed title and restores the fixture', async ({ page }) => {
    await login(page, 'editor');
    await page.goto('/panel/forms');
    await page.locator('tr').filter({ hasText: 'fixture-form-persistence' }).locator('a[href$="/edit"]').click();
    const editUrl = page.url();
    const title = page.locator('#pb-title');
    const original = await title.inputValue();
    try {
        await title.fill('Fictional saved inspection');
        const [response] = await Promise.all([
            page.waitForResponse(response => response.request().method() === 'POST' && response.url() === editUrl.replace(/\/edit$/, '')),
            page.locator('button[form="form-editor"]').click(),
        ]);
        expect(response.status()).toBe(302);
        await page.goto(editUrl);
        await expect(title).toHaveValue('Fictional saved inspection');
    } finally {
        await page.goto(editUrl);
        await title.fill(original);
        const [response] = await Promise.all([
            page.waitForResponse(response => response.request().method() === 'POST' && response.url() === editUrl.replace(/\/edit$/, '')),
            page.locator('button[form="form-editor"]').click(),
        ]);
        expect(response.status()).toBe(302);
        await page.goto(editUrl);
        await expect(title).toHaveValue(original);
    }
});

test('dashboard preview dismisses outside and restores the trigger focus', async ({ page }) => {
    await openEditor(page);
    const trigger = page.locator('[data-pb-preview]');
    await trigger.click();
    const preview = page.locator('dialog.pb-preview');
    await expect(preview).toBeVisible();
    await preview.locator('.widget-body').first().click();
    await expect(preview).toBeVisible();
    await page.mouse.click(2, 2);
    await expect(preview).toHaveCount(0);
    await expect(trigger).toBeFocused();
});

for (const [locale, label] of [['es', 'No hay datos disponibles'], ['en', 'No data available']]) {
    test(`preview localizes empty tables and leaderboards in ${locale}`, async ({ page }) => {
        await openEditor(page, locale);
        await page.locator('[data-pb-preview]').click();
        const preview = page.locator('dialog.pb-preview');
        await expect(preview.locator('.widget-body').filter({ hasText: label })).toHaveCount(2);
        await page.mouse.click(2, 2);
        await expect(preview).toHaveCount(0);
    });
}
