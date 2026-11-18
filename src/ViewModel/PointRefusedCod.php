<?php
/**
 * Copyright (c) 2026 Polkurier.pl
 * Licensed under the MIT License, see LICENSE.md
 */
declare(strict_types=1);

namespace Polkurier\Multishipping\ViewModel;

use Magento\Framework\View\Element\Block\ArgumentInterface;
use Magento\Multishipping\Model\Checkout\Type\Multishipping;
use Polkurier\Shipping\Api\QuotePointRepositoryInterface;
use Polkurier\Shipping\Model\Carrier\CarrierCatalog;
use Polkurier\Shipping\Model\Carrier\CarrierFeatureResolver;
use Polkurier\Shipping\Model\Carrier\Polkurier;
use Polkurier\Webservice\Exception\Exception as PolkurierException;

/**
 * Whether the billing step explains why cash on delivery is missing: an address's carrier collects
 * it, but the pickup point chosen for it doesn't.
 */
readonly class PointRefusedCod implements ArgumentInterface
{
    public function __construct(
        private Multishipping $multishipping,
        private QuotePointRepositoryInterface $quotePointRepository,
        private CarrierCatalog $catalog,
        private CarrierFeatureResolver $carrierFeatureResolver,
    ) {}

    public function isRefused(): bool
    {
        $quote = $this->multishipping->getQuote();
        foreach ($quote->getAllShippingAddresses() as $address) {
            $code = Polkurier::extractMethodCode((string)$address->getShippingMethod());
            $point = $code !== null
                ? $this->quotePointRepository->getForQuote((int)$quote->getId(), (int)$address->getId())
                : null;
            if ($point === null || $point->getMethodCode() !== $code || $point->getPointCod() !== false) {
                continue;
            }
            try {
                $carrier = $this->catalog->getCarrier($code);
            } catch (PolkurierException) {
                continue;
            }
            if ($carrier !== null && $this->carrierFeatureResolver->isCodAvailable($carrier)) {
                return true;
            }
        }

        return false;
    }
}
