import { defineConfig, devices } from '@playwright/test';

/**
 * Playwright config for Y-POS E2E tests.
 * Assumes `php artisan serve` is already running on APP_URL (not auto-started,
 * since the app needs a seeded PostgreSQL DB via `php artisan migrate --seed`).
 */
export default defineConfig({
    testDir: './tests/e2e',
    fullyParallel: true,
    forbidOnly: !!process.env.CI,
    retries: process.env.CI ? 2 : 0,
    reporter: 'html',
    use: {
        baseURL: process.env.PLAYWRIGHT_BASE_URL ?? 'http://127.0.0.1:8000',
        trace: 'on-first-retry',
    },
    projects: [
        {
            name: 'chromium',
            use: { ...devices['Desktop Chrome'] },
        },
    ],
});
