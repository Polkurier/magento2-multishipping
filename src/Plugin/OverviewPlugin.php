<?php
/**
 * Copyright (c) 2026 Polkurier.pl
 * All Rights Reserved
 */
declare(strict_types=1);

namespace Polkurier\Multishipping\Plugin;

use Magento\Multishipping\Block\Checkout\Overview;
use Magento\Quote\Model\Quote\Address;
use Magento\Quote\Model\Quote\Address\Rate;
use Polkurier\Shipping\Model\Carrier\Polkurier;
use Polkurier\Shipping\Model\Checkout\PointDescription;
use Polkurier\Shipping\Model\OrderPointStore;

/**
 * The multi-address review step prints a method as "carrier title (method title)". The module's
 * methods have no carrier title, which would leave "(Paczkomat InPost)"; they get the same neutral
 * heading the shipping step uses, and the pickup point chosen for the address, as the order will
 * have it. A copy of the rate is changed, never the rate itself.
 */
readonly class OverviewPlugin
{
    public function __construct(
        private OrderPointStore $pointStore,
        private PointDescription $pointDescription,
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
            $rate->setCarrierTitle((string)\__('Delivery'));
        }
        $point = $address instanceof Address && $address->getQuoteId()
            ? $this->pointStore->getForQuote((int)$address->getQuoteId(), (int)$address->getId())
            : null;
        if ($point !== null && $point->getMethodCode() === (string)$rate->getMethod()) {
            $rate->setMethodTitle($this->pointDescription->describe((string)$rate->getMethodTitle(), $point->getPointId(), $point->getPointLabel()));
        }

        return $rate;
    }
}
