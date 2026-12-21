import { execFile } from 'node:child_process';
import { promisify } from 'node:util';
import { expect } from '@playwright/test';

const run = promisify(execFile);
const sentry = new URL('../node_modules/.bin/sentry', import.meta.url).pathname;
const session = process.env.SENTRY_LOCAL_SESSION as string;

export type SentryEvent = {
    environment?: string;
    release?: string;
    platform?: string;
    user?: { username?: string | null } | null;
    exception?: { values: { type: string; value: string }[] };
};

type EventSummary = { eventId: string; title: string; type: string };

export function marker(): string {
    return `m${Date.now()}${Math.random().toString(36).slice(2, 8)}`;
}

async function sentryJson<T>(...args: string[]): Promise<T> {
    const { stdout } = await run(sentry, ['local', ...args, '--json']);
    return JSON.parse(stdout) as T;
}

async function listErrors(): Promise<EventSummary[]> {
    const { events } = await sentryJson<{ events: EventSummary[] }>('event', 'list', session);
    return events.filter((event) => event.type === 'error');
}

/**
 * Error events whose title contains the marker. The title is "<exception type>: <message>".
 */
export async function errorsWithMarker(value: string): Promise<EventSummary[]> {
    return (await listErrors()).filter((event) => event.title.includes(value));
}

/**
 * Waits until Sentry received exactly one error event containing the marker and returns its payload.
 */
export async function waitForError(value: string): Promise<SentryEvent> {
    await expect.poll(async () => (await errorsWithMarker(value)).length, { timeout: 15_000 }).toBe(1);

    const [summary] = await errorsWithMarker(value);

    return eventPayload(summary);
}

/**
 * Waits until Sentry received more error events containing the text than before and returns the newest one's payload.
 * For errors whose message the test cannot put a marker into.
 */
export async function waitForNewError(value: string, before: number): Promise<SentryEvent> {
    await expect.poll(async () => (await errorsWithMarker(value)).length, { timeout: 15_000 }).toBeGreaterThan(before);

    return eventPayload((await errorsWithMarker(value)).at(-1)!);
}

async function eventPayload(summary: EventSummary): Promise<SentryEvent> {
    // The envelope is [header, [[item header, item payload], ...]]
    const { envelope } = await sentryJson<{ envelope: [unknown, [{ type: string }, SentryEvent][]] }>(
        'event',
        'view',
        session,
        summary.eventId,
    );

    const item = envelope[1].find(([header]) => header.type === 'event');
    expect(item, `event item in envelope of ${summary.eventId}`).toBeDefined();

    return item![1];
}
