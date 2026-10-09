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
use Polkurier\Shipping\Api\QuotePointRepositoryInterface;
use Polkurier\Shipping\Model\Carrier\Polkurier;
use Polkurier\Shipping\Model\PickupPoint\PointDescriptionBuilder;

/**
 * The multi-address review step prints a method as "carrier title (method title)". The module's
 * methods have no carrier title, which would leave just "(Paczkomat InPost)". So they get the same
 * Delivery heading the shipping step uses, and the pickup point chosen for the address, as the
 * order will show it. A copy of the rate is changed, never the rate itself.
 */
readonly class OverviewPlugin
{
    public function __construct(
        private QuotePointRepositoryInterface $quotePointRepository,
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
            ? $this->quotePointRepository->getForQuote((int)$address->getQuoteId(), (int)$address->getId())
            : null;
        if ($point !== null && $point->getMethodCode() === (string)$rate->getMethod()) {
            $rate->setMethodTitle($this->pointDescriptionBuilder->describe(
                (string)$rate->getMethodTitle(),
                $point->getPointId(),
                $point->getPointLabel(),
            ));
        }

        return $rate;
    }
}
