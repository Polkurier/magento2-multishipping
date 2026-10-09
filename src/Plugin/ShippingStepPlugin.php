<?php
/**
 * Copyright (c) 2026 Polkurier.pl
 * Licensed under the MIT License, see LICENSE.md
 */
declare(strict_types=1);

namespace Polkurier\Multishipping\Plugin;

use Magento\Framework\DataObject;
use Magento\Multishipping\Block\Checkout\Shipping;
use Magento\Quote\Model\Quote\Address;
use Polkurier\Multishipping\Block\PickupPoint;
use Polkurier\Shipping\Model\Carrier\Polkurier;

/**
 * The multi-address shipping step: renders the pickup point picker under each address's delivery
 * methods, in the slot the step leaves for it, and heads the module's methods with Delivery.
 */
readonly class ShippingStepPlugin
{
    public function afterGetItemsBoxTextAfter(Shipping $subject, string $result, DataObject $address): string
    {
        $picker = $subject->getChildBlock('pickup_point');
        if (!$picker instanceof PickupPoint || !$address instanceof Address) {
            return $result;
        }

        return $result . $picker->setAddress($address)->toHtml();
    }

    /**
     * The step heads each carrier's methods with the carrier's configured title, or its code when
     * there is none. The module's methods are headed with Delivery instead.
     *
     * @param string $carrierCode
     */
    public function afterGetCarrierName(Shipping $subject, mixed $result, $carrierCode): mixed
    {
        return $carrierCode === Polkurier::CODE ? (string)__('Delivery') : $result;
    }
}
