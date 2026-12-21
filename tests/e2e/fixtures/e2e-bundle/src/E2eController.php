<?php

declare(strict_types=1);

namespace Frosh\SentryBundle\E2e;

use Symfony\Component\Console\Exception\CommandNotFoundException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Throws exceptions on purpose, so the e2e tests can check what is reported to Sentry.
 * The marker query parameter ends up in the exception message, so a test can find its own event.
 */
#[Route(defaults: ['_routeScope' => ['storefront']])]
class E2eController
{
    #[Route(path: '/e2e/error', name: 'frontend.e2e.error', methods: ['GET'])]
    public function error(Request $request): never
    {
        throw new \RuntimeException('e2e error ' . $request->query->getString('marker'));
    }

    /**
     * Shopware configures NotFoundHttpException with log level notice, so UseShopwareExceptionIgnores drops it.
     */
    #[Route(path: '/e2e/notice', name: 'frontend.e2e.notice', methods: ['GET'])]
    public function notice(Request $request): never
    {
        throw new NotFoundHttpException('e2e notice ' . $request->query->getString('marker'));
    }

    /**
     * Part of the ignore_exceptions list this bundle ships in Resources/config/packages/sentry.yaml.
     */
    #[Route(path: '/e2e/ignored', name: 'frontend.e2e.ignored', methods: ['GET'])]
    public function ignored(Request $request): never
    {
        throw new CommandNotFoundException('e2e ignored ' . $request->query->getString('marker'));
    }
}
