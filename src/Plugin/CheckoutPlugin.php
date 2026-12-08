<?php
/**
 * Copyright (c) 2026 Polkurier.pl
 * Licensed under the MIT License, see LICENSE.md
 */
declare(strict_types=1);

namespace Polkurier\Multishipping\Plugin;

use Magento\Framework\App\RequestInterface;
use Magento\Framework\Exception\InputException;
use Magento\Framework\Exception\LocalizedException;
use Magento\Multishipping\Model\Checkout\Type\Multishipping;
use Polkurier\Shipping\Api\PickupPointManagementInterface;
use Polkurier\Webservice\Enum\Courier\PointRequirementEnum;

/**
 * Takes each address's pickup point along with its shipping method, and refuses to create the
 * orders while an address whose method needs a point has none. When Polkurier can't be asked, a
 * point sent is kept and none is asked for, so checkout goes on.
 */
readonly class CheckoutPlugin
{
    public function __construct(
        private RequestInterface $request,
        private PickupPointManagementInterface $pickupPointManagement,
    ) {}

    /**
     * @param array<int|string, mixed> $methods shipping method by quote address id
     *
     * @return null
     * @throws LocalizedException
     */
    public function beforeSetShippingMethods(Multishipping $subject, $methods)
    {
        $cartId = (int)$subject->getQuote()->getId();
        $points = (array)$this->request->getParam('pickup_point', []);
        foreach ($subject->getQuote()->getAllShippingAddresses() as $address) {
            $addressId = (int)$address->getId();
            // Magento keeps the method of an address no method was sent for, so its point stays too.
            if (!isset($methods[$addressId])) {
                continue;
            }
            $method = (string)$methods[$addressId];
            $pointId = \is_scalar($points[$addressId] ?? null) ? \trim((string)$points[$addressId]) : '';
            $requirement = $this->findPointRequirement($method);
            if ($pointId !== '' && $requirement !== PointRequirementEnum::None) {
                $this->pickupPointManagement->selectPoint($cartId, $method, $pointId, $addressId);
            } elseif ($requirement === PointRequirementEnum::Required) {
                throw new InputException(__('Choose a pickup point for the selected delivery method.'));
            } else {
                $this->pickupPointManagement->clearPoint($cartId, $addressId);
            }
        }

        return null;
    }

    /**
     * @return null
     * @throws InputException
     */
    public function beforeCreateOrders(Multishipping $subject)
    {
        $cartId = (int)$subject->getQuote()->getId();
        foreach ($subject->getQuote()->getAllShippingAddresses() as $address) {
            $method = (string)$address->getShippingMethod();
            if ($this->findPointRequirement($method) === PointRequirementEnum::Required
                && $this->pickupPointManagement->getSelectedPoint($cartId, $method, (int)$address->getId()) === null
            ) {
                throw new InputException(__('Choose a pickup point for the selected delivery method.'));
            }
        }

        return null;
    }

    /**
     * Whether the method delivers to a point, or null when Polkurier can't be asked.
     */
    private function findPointRequirement(string $method): ?PointRequirementEnum
    {
        try {
            return $this->pickupPointManagement->getPointRequirement($method);
        } catch (LocalizedException) {
            return null;
        }
    }
}
