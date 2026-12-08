import { defineConfig, devices } from '@playwright/test';

export default defineConfig({
    testDir: './tests/Browser/specs',
    globalSetup: './tests/Browser/setup.js',
    fullyParallel: false,
    workers: 1,
    retries: process.env.CI ? 1 : 0,
    forbidOnly: Boolean(process.env.CI),
    timeout: 45_000,
    expect: { timeout: 8_000, toHaveScreenshot: { animations: 'disabled', maxDiffPixelRatio: 0.002 } },
    reporter: [['list'], ['html', { open: 'never' }]],
    snapshotPathTemplate: '{testDir}/../snapshots/{projectName}/{arg}{ext}',
    use: {
        baseURL: 'http://127.0.0.1:8765',
        locale: 'en-US', timezoneId: 'Europe/Madrid', reducedMotion: 'reduce',
        trace: 'retain-on-failure', screenshot: 'only-on-failure',
    },
    projects: [
        { name: 'chromium', use: { ...devices['Desktop Chrome'], viewport: { width: 1440, height: 1000 } } },
        { name: 'firefox', use: { ...devices['Desktop Firefox'] } },
        { name: 'webkit', use: { ...devices['Desktop Safari'] } },
        { name: 'touch', use: { ...devices['iPhone 13'], defaultBrowserType: 'chromium' } },
    ],
});
