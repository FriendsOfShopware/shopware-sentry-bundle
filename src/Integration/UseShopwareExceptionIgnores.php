<?php

namespace Frosh\SentryBundle\Integration;

use Sentry\Event;
use Sentry\Integration\IntegrationInterface;
use Sentry\SentrySdk;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

class UseShopwareExceptionIgnores implements IntegrationInterface
{
    public function __construct(private readonly EventDispatcherInterface $eventDispatcher) {}

    public function setupOnce(): void
    {
        $eventDispatcher = $this->eventDispatcher;

        SentrySdk::getGlobalScope()->addEventProcessor(static function (Event $event) use ($eventDispatcher): ?Event {
            $exceptions = $event->getExceptions();

            if ($exceptions === []) {
                return $event;
            }

            $exceptions = $eventDispatcher->dispatch(new FilterExceptionEvent(array_values($exceptions)))->getExceptions();

            // All exceptions were filtered out, drop the event entirely
            if ($exceptions === []) {
                return null;
            }

            $event->setExceptions($exceptions);

            return $event;
        });
    }
}
