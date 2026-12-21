import { expect, test } from '@playwright/test';
import { errorsWithMarker, marker, waitForError } from './sentry';
import { login, registerCustomer } from './shop';

test.describe('PHP errors', () => {
    test('are reported with environment and release', async ({ request }) => {
        const id = marker();

        const response = await request.get(`/e2e/error?marker=${id}`);
        expect(response.status()).toBe(500);

        const event = await waitForError(id);
        expect(event.platform).toBe('php');
        expect(event.environment).toBe('e2e');
        expect(event.release).toBe('e2e-release');
        expect(event.exception?.values[0]).toMatchObject({ type: 'RuntimeException', value: `e2e error ${id}` });
    });

    test('with Shopware log level notice are not reported', async ({ request }) => {
        const ignored = marker();
        const barrier = marker();

        expect((await request.get(`/e2e/notice?marker=${ignored}`)).status()).toBe(404);
        // Sentry gets the events in request order, so once the barrier error arrived, the ignored one would have too
        await request.get(`/e2e/error?marker=${barrier}`);
        await waitForError(barrier);

        expect(await errorsWithMarker(ignored)).toEqual([]);
    });

    test('from the bundled ignore list are not reported', async ({ request }) => {
        const ignored = marker();
        const barrier = marker();

        await request.get(`/e2e/ignored?marker=${ignored}`);
        await request.get(`/e2e/error?marker=${barrier}`);
        await waitForError(barrier);

        expect(await errorsWithMarker(ignored)).toEqual([]);
    });

    test('carry the customer number of the logged-in customer', async ({ page, baseURL }) => {
        const customer = await registerCustomer(page.request, baseURL!);
        await login(page, customer);
        const id = marker();

        await page.request.get(`/e2e/error?marker=${id}`);

        const event = await waitForError(id);
        expect(event.user?.username).toBe(customer.customerNumber);
    });

    test('carry no user for guests', async ({ request }) => {
        const id = marker();

        await request.get(`/e2e/error?marker=${id}`);

        const event = await waitForError(id);
        expect(event.user?.username ?? null).toBeNull();
    });
});
