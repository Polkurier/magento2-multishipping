<?php
/**
 * Copyright (c) 2026 Polkurier.pl
 * Licensed under the MIT License, see LICENSE.md
 */
declare(strict_types=1);

namespace Polkurier\Multishipping\Block;

use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;
use Magento\Multishipping\Model\Checkout\Type\Multishipping;
use Polkurier\Shipping\Api\CarrierLogoProviderInterface;
use Polkurier\Shipping\Model\Carrier\Polkurier;

/**
 * Carrier logos for the multi-address checkout's method lists, which print method titles as plain
 * text: a script puts each logo in front of its method's label.
 */
class MethodLogos extends Template
{
    /**
     * @var string
     */
    protected $_template = 'Polkurier_Multishipping::method-logos.phtml';

    /**
     * @param array<string, mixed> $data
     */
    public function __construct(
        Context $context,
        private readonly Multishipping $multishipping,
        private readonly CarrierLogoProviderInterface $carrierLogoProvider,
        array $data = [],
    ) {
        parent::__construct($context, $data);
    }

    /**
     * @return array<string, string> logo URLs by shipping method, e.g. "polkurier_DPD", for the
     *     methods the cart's addresses are offered
     */
    public function getLogos(): array
    {
        $storeId = (int)$this->_storeManager->getStore()->getId();
        $logos = [];
        foreach ($this->multishipping->getQuote()->getAllShippingAddresses() as $address) {
            foreach ($address->getGroupedAllShippingRates()[Polkurier::CODE] ?? [] as $rate) {
                $method = (string)$rate->getCode();
                $logos[$method] ??= $this->carrierLogoProvider->getLogoUrl($method, $storeId);
            }
        }

        return \array_filter($logos);
    }
}
