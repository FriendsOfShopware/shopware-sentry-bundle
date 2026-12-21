<?php

namespace Frosh\SentryBundle;

use Composer\InstalledVersions;
use Composer\Semver\VersionParser;
use Frosh\SentryBundle\DependencyInjection\FroshSentryExtension;
use Frosh\SentryBundle\Instrumentation\SentryProfiler;
use Frosh\SentryBundle\Integration\UseShopwareExceptionIgnores;
use Frosh\SentryBundle\Listener\FixRequestUrlListener;
use Frosh\SentryBundle\Listener\SalesChannelContextListener;
use Frosh\SentryBundle\Subscriber\FilterShopwareExceptionIgnoresSubscriber;
use Frosh\SentryBundle\Subscriber\FlowLogSubscriber;
use Frosh\SentryBundle\Subscriber\MailFailedSubscriber;
use Frosh\SentryBundle\Subscriber\ScheduledTaskSubscriber;
use Shopware\Core\Framework\Bundle;
use Shopware\Core\System\SalesChannel\Event\SalesChannelContextCreatedEvent;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\ExtensionInterface;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Sentry\SentryBundle\Sentry;

class ShopwareSentryBundle extends Bundle
{
    public function build(ContainerBuilder $container): void
    {
        $this->loadConfiguration($container);

        $container
            ->register(SalesChannelContextListener::class)
            ->addArgument('%frosh_sentry.report_customer_number%')
            ->addTag('kernel.event_listener', ['event' => SalesChannelContextCreatedEvent::class, 'method' => '__invoke'])
            ->addTag('kernel.reset', ['method' => 'reset']);

        $container
            ->register(FixRequestUrlListener::class)
            ->addArgument(new Reference(Sentry::class))
            ->addTag('kernel.event_listener', ['event' => RequestEvent::class, 'method' => '__invoke', 'priority' => 3]);

        $container
            ->register(SentryProfiler::class)
            ->addTag('shopware.profiler', ['integration' => 'Sentry']);

        $container
            ->register(UseShopwareExceptionIgnores::class)
            ->addArgument(new Reference('event_dispatcher'));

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
            ->register(FilterShopwareExceptionIgnoresSubscriber::class)
            ->addArgument('%frosh_sentry.exclude_exceptions%')
            ->addTag('kernel.event_subscriber');

        $container
            ->register(FlowLogSubscriber::class)
            ->addTag('kernel.event_subscriber');

        // Shopware 6.7.1+ reports mail transport errors with the mail.sent.error flow event, see FlowLogSubscriber
        if (InstalledVersions::satisfies(new VersionParser(), 'shopware/core', '<6.7.1.0')) {
            $container
                ->register(MailFailedSubscriber::class)
                ->addTag('kernel.event_subscriber');
        }

        $container->addCompilerPass(new CompilerPass\ExceptionConfigCompilerPass());
    }

    public function getContainerExtension(): ExtensionInterface
    {
        return new FroshSentryExtension();
    }

    private function loadConfiguration(ContainerBuilder $container): void
    {
        $loader = new YamlFileLoader($container, new FileLocator(__DIR__ . '/Resources/config/packages'));
        $loader->load('sentry.yaml');
    }
}
