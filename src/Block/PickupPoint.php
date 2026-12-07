<?php
/**
 * Copyright (c) 2026 Polkurier.pl
 * Licensed under the MIT License, see LICENSE.md
 */
declare(strict_types=1);

namespace Polkurier\Multishipping\Block;

use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;
use Magento\Quote\Model\Quote\Address;
use Polkurier\Shipping\Api\PickupPointManagementInterface;
use Polkurier\Shipping\Model\Carrier\Polkurier;
use Polkurier\Webservice\Enum\Courier\PointRequirementEnum;

/**
 * The pickup point pickers for one address on the multi-address checkout's shipping step: one
 * beside each method that delivers to a point, placed there by its script, which opens the map
 * the page has through the polkurier_points_map layout handle.
 *
 * That step is a block template, not the knockout checkout, so the picker is a template too.
 */
class PickupPoint extends Template
{
    /**
     * @var string
     */
    protected $_template = 'Polkurier_Multishipping::pickup-point.phtml';

    private ?Address $address = null;

    /**
     * @param array<string, mixed> $data
     */
    public function __construct(
        Context $context,
        private readonly PickupPointManagementInterface $pickupPointManagement,
        array $data = [],
    ) {
        parent::__construct($context, $data);
    }

    public function setAddress(Address $address): static
    {
        $this->address = $address;

        return $this;
    }

    /**
     * @return array<string, mixed>|null null when no method of the address delivers to a point, or
     *     when Polkurier can't be asked
     */
    public function getWidgetConfig(): ?array
    {
        if ($this->address === null) {
            return null;
        }
        $cartId = (int)$this->address->getQuoteId();
        $addressId = (int)$this->address->getId();
        $methods = [];
        $selected = null;
        try {
            foreach ($this->address->getGroupedAllShippingRates()[Polkurier::CODE] ?? [] as $rate) {
                $method = (string)$rate->getCode();
                $requirement = $this->pickupPointManagement->getPointRequirement($method);
                if ($requirement === PointRequirementEnum::None) {
                    continue;
                }
                $methods[$method] = ['required' => $requirement === PointRequirementEnum::Required];
                $point = $this->pickupPointManagement->getSelectedPoint($cartId, $method, $addressId);
                if ($point !== null) {
                    $selected = [
                        'method' => $method,
                        'id' => $point->getPointId(),
                        'label' => (string)$point->getPointLabel(),
                    ];
                }
            }
        } catch (LocalizedException) {
            // The map can't be opened either: the address goes on without a point.
            return null;
        }
        if ($methods === []) {
            return null;
        }

        return [
            'addressId' => $addressId,
            'methods' => $methods,
            'selected' => $selected,
            // Where the point map starts: the postcode alone, which the city can't contradict.
            'searchQuery' => \trim((string)$this->address->getPostcode()),
        ];
    }
}
