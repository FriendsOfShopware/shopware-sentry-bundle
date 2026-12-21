<?php

declare(strict_types=1);

namespace Frosh\SentryBundle\E2e;

use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\Bundle\Bundle;

class E2eBundle extends Bundle
{
    public function build(ContainerBuilder $container): void
    {
        $container
            ->register(E2eController::class)
            ->setPublic(true)
            ->addTag('controller.service_arguments');
    }
}
