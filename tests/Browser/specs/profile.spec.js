import { expect, login, noOverflow, test } from './helpers.js';

test('profile preferences need no password and sensitive changes require the current password', async ({ page }) => {
    await login(page, 'user', 'es');
    await page.goto('/profile');
    const save = page.locator('form[action$="/profile"] button[type=submit]');
    const current = page.locator('#current_password');
    const email = page.locator('#email');
    const name = page.locator('#name');
    const setPassword = async password => {
        await page.locator('#password').fill(password);
        await page.locator('#password_confirmation').fill(password);
    };

    await expect(current).toHaveAccessibleName('Contraseña actual');
    await expect(current).toHaveAccessibleDescription('Solo es necesaria para cambiar el correo o la contraseña.');
    await email.fill('updated@example.test');
    await save.click();
    await expect(page.getByRole('alert')).toHaveText('Introduce tu contraseña actual para cambiar el correo o la contraseña.');

    await name.fill('Unsaved name');
    await current.fill('wrong-fixture-password');
    await setPassword('changed-fixture-password');
    await save.click();
    await expect(current).toHaveAttribute('aria-invalid', 'true');
    await expect(page.getByRole('alert')).toHaveText('La contraseña actual es incorrecta.');
    for (const field of [current, page.locator('#password'), page.locator('#password_confirmation')]) {
        await expect(field).toHaveValue('');
    }
    await noOverflow(page);
    await page.reload();
    await expect(name).toHaveValue('User Fixture');
    await expect(email).toHaveValue('user@example.test');

    try {
        await name.fill('Updated name');
        await page.locator('#locale').selectOption('en');
        await save.click();
        await expect(page.locator('html')).toHaveAttribute('lang', 'en');
        await expect(name).toHaveValue('Updated name');
        await expect(current).toHaveAccessibleName('Current Password');

        await email.fill('updated@example.test');
        await current.fill('browser-fixture-password');
        await setPassword('changed-fixture-password');
        await save.click();
        await expect(page.locator('#toast')).toContainText('Profile updated successfully.');
        await page.reload();
        await expect(email).toHaveValue('updated@example.test');
    } finally {
        // Restore the shared fixture using the new password if the change succeeded.
        await page.goto('/profile');
        await name.fill('User Fixture');
        await page.locator('#locale').selectOption('en');
        if (await email.inputValue() === 'updated@example.test') {
            await email.fill('user@example.test');
            await current.fill('changed-fixture-password');
            await setPassword('browser-fixture-password');
        }
        await save.click();
        await expect(page.locator('#current-password-error')).toHaveCount(0);
        await page.reload();
        await expect(email).toHaveValue('user@example.test');
    }
});
