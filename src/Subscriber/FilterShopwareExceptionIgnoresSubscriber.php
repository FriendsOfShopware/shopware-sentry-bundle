<?php

namespace Frosh\SentryBundle\Subscriber;

use Frosh\SentryBundle\Integration\FilterExceptionEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class FilterShopwareExceptionIgnoresSubscriber implements EventSubscriberInterface
{
    /**
     * @param array<string, array{log_level?: string|null}> $exceptions
     */
    public function __construct(private readonly array $exceptions) {}

    public static function getSubscribedEvents(): array
    {
        return [
            FilterExceptionEvent::class => 'filterSentryExceptions',
        ];
    }

    public function filterSentryExceptions(FilterExceptionEvent $event): void
    {
        $thrownException = $event->getExceptions()[0] ?? null;

        if ($thrownException === null) {
            return;
        }

        if (($this->exceptions[$thrownException->getType()]['log_level'] ?? null) === 'notice') {
            $event->setExceptions([]);
        }
    }
}
