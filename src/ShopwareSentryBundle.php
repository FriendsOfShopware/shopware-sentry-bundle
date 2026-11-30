<?php

namespace Frosh\SentryBundle;

use Frosh\SentryBundle\DependencyInjection\FroshSentryExtension;
use Frosh\SentryBundle\Instrumentation\SentryProfiler;
use Frosh\SentryBundle\Integration\UseShopwareExceptionIgnores;
use Frosh\SentryBundle\Listener\FixRequestUrlListener;
use Frosh\SentryBundle\Listener\SalesChannelContextListener;
use Frosh\SentryBundle\Subscriber\FlowLogSubscriber;
use Frosh\SentryBundle\Subscriber\ScheduledTaskSubscriber;
use Shopware\Core\Framework\Bundle;
use Shopware\Core\System\SalesChannel\Event\SalesChannelContextCreatedEvent;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\ExtensionInterface;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Sentry\State\HubInterface;

class ShopwareSentryBundle extends Bundle
{
    public function build(ContainerBuilder $container): void
    {
        $container
            ->register(SalesChannelContextListener::class)
            ->addArgument('%frosh_sentry.report_customer_number%')
            ->addTag('kernel.event_listener', ['event' => SalesChannelContextCreatedEvent::class, 'method' => '__invoke'])
            ->addTag('kernel.reset', ['method' => 'reset']);

        $container
            ->register(FixRequestUrlListener::class)
            ->addArgument(new Reference(HubInterface::class))
            ->addTag('kernel.event_listener', ['event' => RequestEvent::class, 'method' => '__invoke', 'priority' => 3]);

        $container
            ->register(SentryProfiler::class)
            ->addTag('shopware.profiler', ['integration' => 'Sentry']);

        $container
            ->register(UseShopwareExceptionIgnores::class)
            ->addArgument('%frosh_sentry.exclude_exceptions%');

        $container
            ->register(ScheduledTaskSubscriber::class)
            ->addArgument(new Reference('scheduled_task.repository'))
            ->addArgument('%frosh_sentry.report_scheduled_tasks%')
            ->addArgument('%frosh_sentry.scheduled_tasks.checkin_margin%')
            ->addArgument('%frosh_sentry.scheduled_tasks.max_runtime%')
            ->addArgument('%frosh_sentry.scheduled_tasks.failure_issue_threshold%')
            ->addArgument('%frosh_sentry.scheduled_tasks.recovery_threshold%')
            ->addTag('kernel.event_subscriber');

        $container
            ->register(FlowLogSubscriber::class)
            ->addTag('kernel.event_subscriber');

        $container->addCompilerPass(new CompilerPass\ExceptionConfigCompilerPass());
    }

    public function getContainerExtension(): ExtensionInterface
    {
        return new FroshSentryExtension();
    }
}
