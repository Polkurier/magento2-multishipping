<?php
/**
 * Copyright (c) 2026 Polkurier.pl
 * All Rights Reserved
 */
declare(strict_types=1);

namespace Polkurier\Multishipping\Block;

use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;
use Magento\Quote\Model\Quote\Address;
use Polkurier\Shipping\Api\QuotePointRepositoryInterface;
use Polkurier\Shipping\Model\PickupPoint\MapConfigProvider;

/**
 * The pickup point pickers of one address of the multi-address checkout's shipping step: one beside
 * each method that delivers to a point, put there by its script.
 *
 * That step is a block template, not the knockout checkout, so the picker is a template too.
 * Nothing it outputs may name Polkurier.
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
        private readonly MapConfigProvider $mapConfigProvider,
        private readonly QuotePointRepositoryInterface $quotePointRepository,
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
     * @return array<string, mixed>|null null when no method of the address can take a point
     */
    public function getWidgetConfig(): ?array
    {
        if ($this->address === null) {
            return null;
        }
        $addressId = (int)$this->address->getId();
        $config = $this->mapConfigProvider->getMapConfig(
            $this->quotePointRepository->getForQuote((int)$this->address->getQuoteId(), $addressId),
        );
        if ((array)$config['methods'] === []) {
            return null;
        }

        return $config + [
            'addressId' => $addressId,
            // Where the point map starts: the postcode alone, which the city can't contradict.
            'searchQuery' => \trim((string)$this->address->getPostcode()),
        ];
    }
}
