<?php
/**
 * Copyright (c) 2026 Polkurier.pl
 * Licensed under the MIT License, see LICENSE.md
 */
declare(strict_types=1);

namespace Polkurier\Multishipping\Block;

use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;
use Polkurier\Shipping\Model\Carrier\CarrierLogoStorage;
use Polkurier\Shipping\Model\Carrier\Polkurier;
use Polkurier\Shipping\Model\CarrierConfig\CarrierConfigProvider;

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
        private readonly CarrierConfigProvider $carrierConfigProvider,
        private readonly CarrierLogoStorage $carrierLogoStorage,
        array $data = [],
    ) {
        parent::__construct($context, $data);
    }

    /**
     * @return array<string, string> logo URLs by shipping method code, e.g. "…_DPD"
     */
    public function getLogos(): array
    {
        $store = $this->_storeManager->getStore();
        $logos = [];
        foreach ($this->carrierConfigProvider->getActive() as $code => $config) {
            $url = $this->carrierLogoStorage->getUrlFor($config, (int)$store->getId());
            if ($url !== null) {
                $logos[Polkurier::buildShippingMethod($code)] = $url;
            }
        }

        return $logos;
    }
}
