<?php
/**
 * Copyright (c) 2026 Polkurier.pl
 * Licensed under the MIT License, see LICENSE.md
 */
declare(strict_types=1);

namespace Polkurier\Multishipping\Plugin;

use Magento\Framework\App\RequestInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Multishipping\Model\Checkout\Type\Multishipping;
use Polkurier\Shipping\Model\Carrier\Polkurier;
use Polkurier\Shipping\Model\PickupPoint\PointSelectionRecorder;

/**
 * Pickup points in the multi-address checkout: stored per address with the shipping methods,
 * and required again before the orders are placed. The points come with the shipping step's post
 * (pickup_point, by address id), which is the only place Magento sets the methods from.
 */
readonly class CheckoutPlugin
{
    public function __construct(
        private RequestInterface $request,
        private PointSelectionRecorder $pointSelectionRecorder,
    ) {}

    /**
     * @param array<int|string, string> $methods shipping method codes by quote address id
     *
     * @return null
     * @throws LocalizedException when a method needs a point and none, or an unknown one, was chosen
     */
    public function beforeSetShippingMethods(Multishipping $subject, $methods)
    {
        $quote = $subject->getQuote();
        $points = (array)$this->request->getParam('pickup_point', []);
        foreach ($quote->getAllShippingAddresses() as $address) {
            $addressId = (int)$address->getId();
            // Magento keeps the method of an address no method was sent for, so its point stays too.
            if (!isset($methods[$addressId])) {
                continue;
            }
            $method = (string)$methods[$addressId];
            $code = Polkurier::extractMethodCode($method);
            $pointId = $points[$addressId] ?? null;
            $this->pointSelectionRecorder->select(
                $quote,
                $code !== null ? Polkurier::CODE : $method,
                (string)$code,
                \is_scalar($pointId) ? (string)$pointId : null,
                $addressId,
            );
        }

        return null;
    }

    /**
     * @return null
     * @throws LocalizedException
     */
    public function beforeCreateOrders(Multishipping $subject)
    {
        $quote = $subject->getQuote();
        foreach ($quote->getAllShippingAddresses() as $address) {
            $code = Polkurier::extractMethodCode((string)$address->getShippingMethod());
            if ($code !== null) {
                $this->pointSelectionRecorder->requirePoint($quote, $code, (int)$address->getId());
            }
        }

        return null;
    }
}
