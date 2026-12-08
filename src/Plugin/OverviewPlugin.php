<?php
/**
 * Copyright (c) 2026 Polkurier.pl
 * Licensed under the MIT License, see LICENSE.md
 */
declare(strict_types=1);

namespace Polkurier\Multishipping\Plugin;

use Magento\Multishipping\Block\Checkout\Overview;
use Magento\Quote\Model\Quote\Address;
use Magento\Quote\Model\Quote\Address\Rate;
use Polkurier\Multishipping\Model\PointDescriptionBuilder;
use Polkurier\Shipping\Api\PickupPointManagementInterface;
use Polkurier\Shipping\Model\Carrier\Polkurier;

/**
 * On the review step, each Polkurier method is titled "Delivery" when it has no title of its own,
 * and names its address's pickup point as the order will.
 */
readonly class OverviewPlugin
{
    public function __construct(
        private PickupPointManagementInterface $pickupPointManagement,
        private PointDescriptionBuilder $pointDescriptionBuilder,
    ) {}

    /**
     * @param mixed $result
     * @param Address $address
     *
     * @return mixed
     */
    public function afterGetShippingAddressRate(Overview $subject, mixed $result, $address = null): mixed
    {
        if (!$result instanceof Rate || $result->getCarrier() !== Polkurier::CODE) {
            return $result;
        }
        $rate = clone $result;
        if ((string)$rate->getCarrierTitle() === '') {
            $rate->setCarrierTitle((string)__('Delivery'));
        }
        $point = $address instanceof Address && $address->getQuoteId()
            ? $this->pickupPointManagement->getSelectedPoint(
                (int)$address->getQuoteId(),
                (string)$rate->getCode(),
                (int)$address->getId(),
            )
            : null;
        if ($point !== null) {
            $rate->setMethodTitle($this->pointDescriptionBuilder->describe((string)$rate->getMethodTitle(), $point));
        }

        return $rate;
    }
}
