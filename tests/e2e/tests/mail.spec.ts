import { expect, test } from '@playwright/test';
import { errorsWithMarker, marker, waitForError, waitForNewError } from './sentry';
import { registerCustomer } from './shop';

// The shop's MAILER_DSN points to a closed port (see playwright.config.ts), so every mail fails to send
test('mail errors are reported once as flow event', async ({ request, baseURL }) => {
    const before = (await errorsWithMarker('mail.sent.error')).length;

    // The registration sends the registration confirmation mail
    await registerCustomer(request, baseURL!);

    const event = await waitForNewError('mail.sent.error', before);
    // Sentry lists the exception chain innermost first. Shopware 6.7.1+ wraps the transport error in a MailException,
    // before that the bundle reports the transport error itself
    expect(event.exception?.values).toEqual([
        expect.objectContaining({
            value: expect.stringContaining('Connection could not be established with host "127.0.0.1:1"'),
        }),
        expect.objectContaining({
            type: 'Frosh\\SentryBundle\\Exception\\FlowEventException',
            value: 'Flow event mail.sent.error level error occurred',
        }),
    ]);

    // Make sure it was not reported twice: once the later barrier error arrived, a second report would have too
    const barrier = marker();
    await request.get(`/e2e/error?marker=${barrier}`);
    await waitForError(barrier);
    expect(await errorsWithMarker('mail.sent.error')).toHaveLength(before + 1);
});
