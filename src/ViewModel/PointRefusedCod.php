<?php
/**
 * Copyright (c) 2026 Polkurier.pl
 * Licensed under the MIT License, see LICENSE.md
 */
declare(strict_types=1);

namespace Polkurier\Multishipping\ViewModel;

use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Magento\Multishipping\Model\Checkout\Type\Multishipping;
use Polkurier\Shipping\Api\PickupPointManagementInterface;

/**
 * Whether the billing step explains why cash on delivery is missing: an address's carrier collects
 * it, but the pickup point selected for it doesn't. Said only when Polkurier confirms it.
 */
readonly class PointRefusedCod implements ArgumentInterface
{
    public function __construct(
        private Multishipping $multishipping,
        private PickupPointManagementInterface $pickupPointManagement,
    ) {}

    public function isRefused(): bool
    {
        $quote = $this->multishipping->getQuote();
        foreach ($quote->getAllShippingAddresses() as $address) {
            try {
                $point = $this->pickupPointManagement->getSelectedPoint(
                    (int)$quote->getId(),
                    (string)$address->getShippingMethod(),
                    (int)$address->getId(),
                );
                if ($point !== null && $this->pickupPointManagement->isCodRefused($point)) {
                    return true;
                }
            } catch (LocalizedException) {
                continue;
            }
        }

        return false;
    }
}
