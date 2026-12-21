<?php

namespace Frosh\SentryBundle\Integration;

use Sentry\Event;
use Sentry\Integration\IntegrationInterface;
use Sentry\SentrySdk;

class UseShopwareExceptionIgnores implements IntegrationInterface
{
    /**
     * @param array<string, array{log_level: string}> $exceptions
     */
    public function __construct(private readonly array $exceptions) {}

    public function setupOnce(): void
    {
        $exceptions = $this->exceptions;

        SentrySdk::getGlobalScope()->addEventProcessor(function (Event $event) use ($exceptions): ?Event {
            $eventExceptions = $event->getExceptions()[0] ?? null;

            if ($eventExceptions === null) {
                return $event;
            }

            $config = $exceptions[$eventExceptions->getType()] ?? [];

            if (!isset($config['log_level'])) {
                return $event;
            }

            if ($config['log_level'] === 'notice') {
                return null;
            }

            return $event;
        });
    }
}
