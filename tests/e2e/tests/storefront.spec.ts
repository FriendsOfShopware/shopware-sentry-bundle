import { Page, expect, test } from '@playwright/test';
import { marker, waitForError } from './sentry';
import { login, registerCustomer } from './shop';

const deferred = process.env.E2E_DEFER === '1';

async function throwInBrowser(page: Page, message: string): Promise<void> {
    // Thrown from a timer, so it is an uncaught error that Sentry's global handler sees
    await page.evaluate((text) => {
        setTimeout(() => {
            throw new Error(text);
        });
    }, message);
}

test.describe(`Storefront (${deferred ? 'deferred' : 'blocking'} SDK)`, () => {
    test('loads and initializes the browser SDK', async ({ page }) => {
        await page.goto('/');

        const script = page.locator('script[src*="browser.sentry-cdn.com"]');
        await expect(script).toHaveCount(1);
        expect(await script.getAttribute('defer')).toBe(deferred ? '' : null);

        const options = await page.evaluate(() => {
            const client = (window as any).Sentry?.getClient();

            return client && { dsn: client.getOptions().dsn, environment: client.getOptions().environment };
        });
        expect(options).toEqual({ dsn: process.env.SENTRY_DSN, environment: 'e2e' });
    });

    test('reports JavaScript errors', async ({ page }) => {
        const id = marker();
        await page.goto('/');

        await throwInBrowser(page, `e2e js error ${id}`);

        const event = await waitForError(id);
        expect(event.platform).toBe('javascript');
        expect(event.environment).toBe('e2e');
        expect(event.release).toBe('e2e-release');
        expect(event.exception?.values[0]).toMatchObject({ type: 'Error', value: `e2e js error ${id}` });
        expect(event.user?.username ?? null).toBeNull();
    });

    test('reports the customer number of the logged-in customer', async ({ page, baseURL }) => {
        const customer = await registerCustomer(page.request, baseURL!);
        await login(page, customer);
        const id = marker();
        await page.goto('/account');

        await throwInBrowser(page, `e2e js error ${id}`);

        const event = await waitForError(id);
        expect(event.user?.username).toBe(customer.customerNumber);
    });
});
