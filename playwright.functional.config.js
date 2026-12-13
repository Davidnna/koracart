import { defineConfig } from '@playwright/test';

const baseURL = process.env.KORACART_BASE_URL || 'http://127.0.0.1:8000';

export default defineConfig({
    testDir: './tests/e2e',
    testMatch: '**/production-functional.spec.js',
    fullyParallel: false,
    workers: 1,
    forbidOnly: Boolean(process.env.CI),
    retries: 0,
    timeout: 300_000,
    expect: { timeout: 12_000 },
    reporter: [
        ['list'],
        ['html', { outputFolder: 'playwright-functional-report', open: 'never' }],
    ],
    use: {
        baseURL,
        browserName: 'chromium',
        headless: true,
        trace: 'retain-on-failure',
        screenshot: 'only-on-failure',
        video: 'retain-on-failure',
        actionTimeout: 15_000,
        navigationTimeout: 45_000,
    },
});
