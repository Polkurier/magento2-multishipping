<?php
/**
 * Copyright (c) 2026 Polkurier.pl
 * Licensed under the MIT License, see LICENSE.md
 */
declare(strict_types=1);

namespace Polkurier\Multishipping\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Quote\Model\Quote;
use Magento\Sales\Model\Order;
use Polkurier\Shipping\Api\OrderPointRepositoryInterface;
use Polkurier\Shipping\Api\QuotePointRepositoryInterface;
use Polkurier\Shipping\Logger\Logger;
use Polkurier\Shipping\Model\Carrier\Polkurier;

/**
 * Copies each address's pickup point onto the order placed for it in the multi-address checkout.
 *
 * Event: checkout_submit_all_after (with "orders"; the regular checkout's has "order" and is
 * left to {@see \Polkurier\Shipping\Observer\Checkout\CopyPickupPointToOrderObserver}). The
 * orders are placed by then: a failure is logged, never shown to the customer, and doesn't stop
 * the other orders.
 */
readonly class CopyPointsToOrdersObserver implements ObserverInterface
{
    public function __construct(
        private OrderPointRepositoryInterface $orderPointRepository,
        private QuotePointRepositoryInterface $quotePointRepository,
        private Logger $logger,
    ) {}

    public function execute(Observer $observer): void
    {
        $orders = $observer->getEvent()->getData('orders');
        $quote = $observer->getEvent()->getData('quote');
        if (!\is_array($orders) || !$quote instanceof Quote) {
            return;
        }
        foreach ($orders as $order) {
            if (!$order instanceof Order || !$order->getEntityId()
                || !$order->hasData(TagOrderObserver::FIELD_QUOTE_ADDRESS_ID)
            ) {
                continue;
            }
            try {
                $point = $this->quotePointRepository->getForQuote(
                    (int)$quote->getId(),
                    (int)$order->getData(TagOrderObserver::FIELD_QUOTE_ADDRESS_ID),
                );
                if ($point !== null
                    && Polkurier::extractMethodCode((string)$order->getShippingMethod()) === $point->getMethodCode()
                ) {
                    $this->orderPointRepository->copyFromQuote($point, (int)$order->getEntityId());
                }
            } catch (\Throwable $e) {
                $this->logger->error('Pickup point not copied to the order', [
                    'order' => $order->getIncrementId(),
                    'exception' => $e,
                ]);
            }
        }
    }
}
