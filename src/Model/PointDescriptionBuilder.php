<?php
/**
 * Copyright (c) 2026 Polkurier.pl
 * Licensed under the MIT License, see LICENSE.md
 */
declare(strict_types=1);

namespace Polkurier\Multishipping\Model;

use Polkurier\Shipping\Api\Data\QuotePointInterface;
use Polkurier\Shipping\Api\PickupPointManagementInterface;

/**
 * A shipping method's title with the pickup point selected for it, as a multi-address order's
 * shipping description has it and the review step shows it: "Paczkomat InPost, pickup point WAW01A
 * (name and address)".
 */
readonly class PointDescriptionBuilder
{
    /**
     * The length of the order's shipping_description column.
     */
    private const int MAX_LENGTH = 255;

    public function __construct(
        private PickupPointManagementInterface $pickupPointManagement,
    ) {}

    public function describe(string $title, QuotePointInterface $point): string
    {
        $text = (string)__('%1, pickup point %2', $title, $this->pickupPointManagement->describePoint($point));
        if (\mb_strlen($text) > self::MAX_LENGTH) {
            // The label goes first: the point's code is what the carrier needs.
            $text = (string)__('%1, pickup point %2', $title, $point->getPointId());
        }

        return \mb_substr($text, 0, self::MAX_LENGTH);
    }
}
