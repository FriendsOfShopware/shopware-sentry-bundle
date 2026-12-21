import { expect, test } from '@playwright/test';
import { errorsWithMarker, waitForNewError } from './sentry';
import { registerCustomer } from './shop';

// The shop's MAILER_DSN points to a closed port (see playwright.config.ts), so every mail fails to send
test('mail errors are reported as flow event', async ({ request, baseURL }) => {
    const before = (await errorsWithMarker('mail.sent.error')).length;

    // The registration sends the registration confirmation mail
    await registerCustomer(request, baseURL!);

    const event = await waitForNewError('mail.sent.error', before);
    // Sentry lists the exception chain innermost first
    expect(event.exception?.values).toEqual([
        expect.objectContaining({
            type: 'Shopware\\Core\\Content\\Mail\\MailException',
            value: expect.stringContaining('Connection could not be established with host "127.0.0.1:1"'),
        }),
        expect.objectContaining({
            type: 'Frosh\\SentryBundle\\Exception\\FlowEventException',
            value: 'Flow event mail.sent.error level error occurred',
        }),
    ]);
});
