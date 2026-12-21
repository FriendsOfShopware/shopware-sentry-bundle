// Creates a Sentry Local session (https://cli.sentry.dev/commands/local), points the shop's SENTRY_DSN at it and runs
// Playwright. The tests read the events Sentry received from the session. Arguments are passed to `playwright test`.
import { execFileSync, spawnSync } from 'node:child_process';

const sentry = new URL('./node_modules/.bin/sentry', import.meta.url).pathname;
const playwright = new URL('./node_modules/.bin/playwright', import.meta.url).pathname;

const session = JSON.parse(
    execFileSync(sentry, ['local', 'session', 'create', `shopware-sentry-bundle-e2e-${Date.now()}`, '--host', '127.0.0.1', '--json'], {
        encoding: 'utf8',
    }),
);

// The browser SDK rejects DSNs with an IPv6 host, which a Local daemon already running on localhost hands out
session.dsn = session.dsn.replace('@[::1]:', '@localhost:');

console.log(`Sentry Local session ${session.id}, DSN ${session.dsn}`);

let status = 1;
try {
    status = spawnSync(playwright, ['test', ...process.argv.slice(2)], {
        stdio: 'inherit',
        env: { ...process.env, SENTRY_DSN: session.dsn, SENTRY_LOCAL_SESSION: session.id },
    }).status ?? 1;
} finally {
    execFileSync(sentry, ['local', 'session', 'close', session.id], { stdio: 'ignore' });
}

process.exit(status);
