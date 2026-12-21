<?php

namespace Frosh\SentryBundle\Listener;

use Sentry\State\IsolationScope;
use Shopware\Core\System\SalesChannel\Event\SalesChannelContextCreatedEvent;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Symfony\Contracts\Service\ResetInterface;

use function Sentry\configureIsolationScope;

class SalesChannelContextListener implements ResetInterface
{
    private ?SalesChannelContext $context = null;

    private bool $registered = false;

    public function __construct(private readonly bool $reportCustomerNumber) {}

    public function __invoke(SalesChannelContextCreatedEvent $event): void
    {
        $this->context = $event->getSalesChannelContext();

        if (!$this->registered) {
            $this->registered = true;
            configureIsolationScope([$this, 'configureScopeWithContext']);
        }
    }

    /**
     * @internal
     */
    public function configureScopeWithContext(IsolationScope $scope): void
    {
        if ($this->context === null) {
            return;
        }

        if ($customer = $this->context->getCustomer()) {
            $user = ['id' => $customer->getId()];

            if ($this->reportCustomerNumber) {
                $user['username'] = $customer->getCustomerNumber();
            }

            $scope->setUser($user);
        }

        $scope->setContext('Sales Channel', [
            'id' => $this->context->getSalesChannel()->getId(),
            'name' => $this->context->getSalesChannel()->getName(),
            'languageId' => $this->context->getSalesChannel()->getLanguageId(),
            'currencyId' => $this->context->getSalesChannel()->getCurrencyId(),
        ]);
    }

    public function reset(): void
    {
        $this->context = null;
        $this->registered = false;
    }
}
