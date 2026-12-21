<?php

declare(strict_types=1);

namespace Frosh\SentryBundle\DependencyInjection;

use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

class Configuration implements ConfigurationInterface
{
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('frosh_sentry');
        $rootNode = $treeBuilder->getRootNode();

        // @formatter:off
        $rootNode
            ->children()
                ->booleanNode('report_scheduled_tasks')->defaultFalse()->end()
                ->booleanNode('report_customer_number')->defaultFalse()->end()
                ->arrayNode('scheduled_tasks')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->integerNode('checkin_margin')->defaultNull()->min(1)->end()
                        ->integerNode('max_runtime')->defaultNull()->min(1)->end()
                        ->integerNode('failure_issue_threshold')->defaultNull()->min(1)->end()
                        ->integerNode('recovery_threshold')->defaultNull()->min(1)->end()
                    ->end()
                ->end()
                ->arrayNode('storefront')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->booleanNode('enabled')->defaultFalse()->end()
                        ->booleanNode('defer')->defaultFalse()->end()
                        ->arrayNode('allowUrls')
                            ->scalarPrototype()->end()
                        ->end()
                        ->arrayNode('denyUrls')
                            ->scalarPrototype()->end()
                        ->end()
                        ->arrayNode('replay_recording')
                            ->addDefaultsIfNotSet()
                            ->children()
                                ->booleanNode('enabled')->defaultFalse()->end()
                                ->floatNode('sample_rate')->defaultValue(0.1)->end()
                            ->end()
                        ->end()
                        ->arrayNode('tracing')
                            ->addDefaultsIfNotSet()
                            ->children()
                                ->booleanNode('enabled')->defaultFalse()->end()
                                ->floatNode('sample_rate')->defaultValue(0.1)->end()
                            ->end()
                        ->end()
                        ->scalarNode('javascript_sdk_version')->defaultValue('8.26.0')->end()
                    ->end()
            ->end();
        // @formatter:on

        return $treeBuilder;
    }
}
