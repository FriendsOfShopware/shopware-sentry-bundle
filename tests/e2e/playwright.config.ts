import { defineConfig, devices } from '@playwright/test';

if (!process.env.SENTRY_DSN || !process.env.SENTRY_LOCAL_SESSION) {
    throw new Error('Run the tests with `npm test`, it creates the Sentry Local session the shop reports to.');
}

const baseURL = process.env.APP_URL ?? 'http://127.0.0.1:8000';

export default defineConfig({
    testDir: './tests',
    // All tests share one shop and one Sentry Local session
    workers: 1,
    forbidOnly: !!process.env.CI,
    retries: process.env.CI ? 1 : 0,
    reporter: process.env.CI ? [['list'], ['html', { open: 'never' }]] : 'list',
    use: {
        baseURL,
        trace: 'retain-on-failure',
    },
    projects: [{ name: 'chromium', use: { ...devices['Desktop Chrome'] } }],
    webServer: {
        command: `php -S ${new URL(baseURL).host} -t shop/public router.php`,
        url: `${baseURL}/`,
        reuseExistingServer: false,
        timeout: 60_000,
        env: {
            PHP_CLI_SERVER_WORKERS: '4',
            SENTRY_DSN: process.env.SENTRY_DSN,
            // Nothing listens on port 1, so sending mails fails, see tests/mail.spec.ts
            MAILER_DSN: 'smtp://user:invalid@127.0.0.1:1',
            FROSH_SENTRY_E2E_DEFER: process.env.E2E_DEFER === '1' ? '1' : '0',
        },
    },
});
