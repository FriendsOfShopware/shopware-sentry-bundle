import { APIRequestContext, Page, expect } from '@playwright/test';

export type Customer = { email: string; password: string; customerNumber: string };

async function adminToken(request: APIRequestContext): Promise<string> {
    const response = await request.post('/api/oauth/token', {
        data: { grant_type: 'password', client_id: 'administration', username: 'admin', password: 'shopware', scopes: 'write' },
    });
    expect(response.ok(), await response.text()).toBeTruthy();

    return (await response.json()).access_token;
}

async function adminSearch(request: APIRequestContext, token: string, entity: string, filter: object[]) {
    const response = await request.post(`/api/search/${entity}`, {
        headers: { Authorization: `Bearer ${token}` },
        data: { limit: 1, filter },
    });
    expect(response.ok(), await response.text()).toBeTruthy();

    return (await response.json()).data[0];
}

/**
 * Registers a new customer through the Store API, so the test does not depend on the registration form markup.
 */
export async function registerCustomer(request: APIRequestContext, baseURL: string): Promise<Customer> {
    const token = await adminToken(request);
    const salesChannel = await adminSearch(request, token, 'sales-channel', [
        { type: 'equals', field: 'typeId', value: '8a243080f92e4c719546314b577cf82b' },
    ]);
    const country = await adminSearch(request, token, 'country', [{ type: 'equals', field: 'iso', value: 'DE' }]);

    const email = `e2e-${Date.now()}-${Math.random().toString(36).slice(2, 8)}@example.com`;
    const password = 'shopware-e2e';

    const response = await request.post('/store-api/account/register', {
        headers: { 'sw-access-key': salesChannel.accessKey ?? salesChannel.attributes?.accessKey },
        data: {
            email,
            password,
            firstName: 'E2E',
            lastName: 'Customer',
            storefrontUrl: baseURL,
            acceptedDataProtection: true,
            billingAddress: { street: 'Teststraße 1', zipcode: '12345', city: 'Berlin', countryId: country.id },
        },
    });
    expect(response.ok(), await response.text()).toBeTruthy();

    return { email, password, customerNumber: (await response.json()).customerNumber };
}

/**
 * Logs the customer in, sharing the session cookie with the page.
 */
export async function login(page: Page, customer: Customer): Promise<void> {
    const response = await page.request.post('/account/login', {
        // With redirectTo a successful login redirects, a failed one renders the login page again
        form: { username: customer.email, password: customer.password, redirectTo: 'frontend.account.home.page' },
        maxRedirects: 0,
    });
    expect(response.status(), 'login redirects on success').toBe(302);
}
