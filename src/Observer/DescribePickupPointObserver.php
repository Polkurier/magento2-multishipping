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
use Magento\Quote\Model\Quote\Address;
use Magento\Sales\Model\Order;
use Polkurier\Multishipping\Model\PointDescriptionBuilder;
use Polkurier\Shipping\Api\PickupPointManagementInterface;
use Psr\Log\LoggerInterface;

/**
 * Names each multi-address order's pickup point in its shipping description, before the order is
 * saved and its e-mail sent (see {@see PointDescriptionBuilder}). Magento prints that description
 * wherever it names the shipping method. A failure is logged: the order goes through as it is, with
 * the point still copied to it.
 *
 * Event: checkout_type_multishipping_create_orders_single
 */
readonly class DescribePickupPointObserver implements ObserverInterface
{
    public function __construct(
        private PickupPointManagementInterface $pickupPointManagement,
        private PointDescriptionBuilder $pointDescriptionBuilder,
        private LoggerInterface $logger,
    ) {}

    public function execute(Observer $observer): void
    {
        $order = $observer->getEvent()->getData('order');
        $address = $observer->getEvent()->getData('address');
        if (!$order instanceof Order || !$address instanceof Address || !$address->getQuote() instanceof Quote) {
            return;
        }
        try {
            $point = $this->pickupPointManagement->getSelectedPoint(
                (int)$address->getQuote()->getId(),
                (string)$order->getShippingMethod(),
                (int)$address->getId(),
            );
            if ($point === null) {
                return;
            }
            $order->setShippingDescription(
                $this->pointDescriptionBuilder->describe((string)$order->getShippingDescription(), $point),
            );
        } catch (\Throwable $e) {
            $this->logger->error('Pickup point not added to the shipping description', [
                'order' => $order->getIncrementId(),
                'exception' => $e,
            ]);
        }
    }
}
