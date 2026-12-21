<?php

namespace Frosh\SentryBundle\Integration;

use Sentry\ExceptionDataBag;
use Symfony\Contracts\EventDispatcher\Event;

/**
 * Dispatched before an exception event is sent to Sentry.
 * The first exception is the thrown one, followed by its previous exceptions.
 * Set an empty list to drop the event.
 */
class FilterExceptionEvent extends Event
{
    /**
     * @param list<ExceptionDataBag> $exceptions
     */
    public function __construct(private array $exceptions) {}

    /**
     * @return list<ExceptionDataBag>
     */
    public function getExceptions(): array
    {
        return $this->exceptions;
    }

    /**
     * @param list<ExceptionDataBag> $exceptions
     */
    public function setExceptions(array $exceptions): void
    {
        $this->exceptions = $exceptions;
    }
}
