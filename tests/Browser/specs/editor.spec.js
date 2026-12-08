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
    await page.locator('.pb-pattern-opt[data-layout="1fr 1fr"]').first().click();
    await expect(page.locator('dialog[open]')).toHaveCount(0);
    await page.locator('[data-pb-preview]').click();
    await expect(page.locator('dialog.pb-preview')).toContainText('128');
    await page.keyboard.press('Escape');
    await expect(page.locator('[data-pb-preview]')).toBeFocused();
    await page.locator('[data-toggle-dashboard-json]').click();
    const json = page.locator('textarea[name=config]');
    const before = JSON.parse(await json.inputValue());
    expect(before.widgets[0].layout).toBe('1fr 1fr');
    await json.fill(JSON.stringify({ ...before, title: 'Round trip title' }));
    await page.locator('[data-toggle-dashboard-json]').click();
    await expect(page.locator('#pb-title')).toHaveValue('Round trip title');
    await page.locator('[data-toggle-dashboard-json]').click();
    expect(JSON.parse(await json.inputValue()).widgets).toEqual(before.widgets);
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
