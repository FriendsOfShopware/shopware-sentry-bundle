<?php

namespace Frosh\SentryBundle\Listener;

use Sentry\SentryBundle\Sentry;
use Shopware\Storefront\Framework\Routing\RequestTransformer;
use Symfony\Component\HttpKernel\Event\RequestEvent;

/**
 * This listener overwrites the URL determined by Sentry to the original URL of the request.
 */
class FixRequestUrlListener
{
    public function __construct(private readonly Sentry $sentry) {}

    public function __invoke(RequestEvent $event): void
    {
        $span = $this->sentry->getSpan();

        if ($span === null) {
            return;
        }

        if ($span->getOp() !== 'http.server') {
            return;
        }

        $request = $event->getRequest();

        $url = $request->attributes->get('sw-original-request-uri');

        if (!is_string($url)) {
            return;
        }

        $span->setData(['http.url' => $request->getSchemeAndHttpHost() . $url]);
    }
}
