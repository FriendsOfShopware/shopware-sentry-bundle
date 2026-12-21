<?php

declare(strict_types=1);

namespace Frosh\SentryBundle\DependencyInjection;

use Frosh\SentryBundle\Subscriber\StorefrontPageSubscriber;
use Sentry\Options;
use Symfony\Component\Config\Definition\ConfigurationInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Reference;

class FroshSentryExtension extends Extension
{
    /**
     * @param array<mixed> $configs
     */
    public function load(array $configs, ContainerBuilder $container): void
    {
        /** @var array{report_scheduled_tasks: bool, report_customer_number: bool, scheduled_tasks: array{checkin_margin: int|null, max_runtime: int|null, failure_issue_threshold: int|null, recovery_threshold: int|null}, storefront?: array{enabled: bool, defer: bool, javascript_sdk_version: string, allowUrls?: list<string>, denyUrls?: list<string>, replay_recording?: array{enabled: bool, sample_rate: float}, tracing?: array{enabled: bool, sample_rate: float}}} $config */
        $config = $this->processConfiguration($this->getConfiguration($configs, $container), $configs);

        $container->setParameter('frosh_sentry.report_scheduled_tasks', $config['report_scheduled_tasks']);
        $container->setParameter('frosh_sentry.report_customer_number', $config['report_customer_number']);
        $container->setParameter('frosh_sentry.scheduled_tasks.checkin_margin', $config['scheduled_tasks']['checkin_margin']);
        $container->setParameter('frosh_sentry.scheduled_tasks.max_runtime', $config['scheduled_tasks']['max_runtime']);
        $container->setParameter('frosh_sentry.scheduled_tasks.failure_issue_threshold', $config['scheduled_tasks']['failure_issue_threshold']);
        $container->setParameter('frosh_sentry.scheduled_tasks.recovery_threshold', $config['scheduled_tasks']['recovery_threshold']);

        $this->registerStorefrontConfiguration($config['storefront'] ?? [], $container);
    }

    /**
     * @param array<mixed> $config
     */
    public function getConfiguration(array $config, ContainerBuilder $container): ConfigurationInterface
    {
        return new Configuration();
    }

    /**
     * @param array{enabled?: bool, defer?: bool, javascript_sdk_version?: string, allowUrls?: list<string>, denyUrls?: list<string>, replay_recording?: array{enabled?: bool, sample_rate?: float}, tracing?: array{enabled?: bool, sample_rate?: float}} $config
     */
    private function registerStorefrontConfiguration(array $config, ContainerBuilder $container): void
    {
        if (!($config['enabled'] ?? false)) {
            return;
        }

        $container
            ->register(StorefrontPageSubscriber::class)
            ->setArguments([
                new Reference('sentry.client.options'),
                $config['javascript_sdk_version'] ?? '8.26.0',
                $config['replay_recording']['enabled'] ?? false,
                $config['replay_recording']['sample_rate'] ?? 0.1,
                $config['tracing']['enabled'] ?? false,
                $config['tracing']['sample_rate'] ?? 0.1,
                '%frosh_sentry.report_customer_number%',
                '%shopware.http.cache.enabled%',
                '%shopware.cache.invalidation.http_cache%',
                $config['allowUrls'] ?? [],
                $config['denyUrls'] ?? [],
                $config['defer'] ?? false,
            ])
            ->addTag('kernel.event_subscriber');
    }
}
