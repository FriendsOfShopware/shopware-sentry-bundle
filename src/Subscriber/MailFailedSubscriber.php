<?php

declare(strict_types=1);

namespace Frosh\SentryBundle\Subscriber;

use Frosh\SentryBundle\Exception\FlowEventException;
use Monolog\Level;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Mailer\Event\FailedMessageEvent;

use function Sentry\captureException;

/**
 * Before Shopware 6.7.1, Shopware does not dispatch the mail.sent.error flow event when the mail transport fails,
 * so FlowLogSubscriber does not see the error. Report it the same way FlowLogSubscriber does for newer versions.
 * Only registered for those Shopware versions, see ShopwareSentryBundle.
 */
class MailFailedSubscriber implements EventSubscriberInterface
{
    private const MAIL_ERROR_EVENT_NAME = 'mail.sent.error';

    public static function getSubscribedEvents(): array
    {
        return [FailedMessageEvent::class => 'onFailedMessage'];
    }

    public function onFailedMessage(FailedMessageEvent $event): void
    {
        captureException(new FlowEventException(self::MAIL_ERROR_EVENT_NAME, Level::Error, $event->getError()));
    }
}
