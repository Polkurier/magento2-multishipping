<?php
/**
 * Copyright (c) 2026 Polkurier.pl
 * Licensed under the MIT License, see LICENSE.md
 */
declare(strict_types=1);

namespace Polkurier\Multishipping\Test\Unit\Plugin;

use Magento\Framework\TestFramework\Unit\Helper\ObjectManager;
use Magento\Multishipping\Block\Checkout\Overview;
use Magento\Quote\Model\Quote\Address;
use Magento\Quote\Model\Quote\Address\Rate;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Polkurier\Multishipping\Model\PointDescriptionBuilder;
use Polkurier\Multishipping\Plugin\OverviewPlugin;
use Polkurier\Shipping\Api\Data\QuotePointInterface;
use Polkurier\Shipping\Api\PickupPointManagementInterface;

#[CoversClass(OverviewPlugin::class)]
#[CoversClass(PointDescriptionBuilder::class)]
#[AllowMockObjectsWithoutExpectations]
class OverviewPluginTest extends TestCase
{
    public function testTheReviewNamesTheAddressPointUnderTheDeliveryHeading(): void
    {
        $rate = $this->createRate('polkurier', 'INPOST_PACZKOMAT', 'Paczkomat InPost');

        $shown = $this->createPlugin('polkurier_INPOST_PACZKOMAT')->afterGetShippingAddressRate(
            $this->createStub(Overview::class),
            $rate,
            $this->createAddress(),
        );

        self::assertSame(
            ['Delivery', 'Paczkomat InPost, pickup point WAW01A (Prosta 1, Warszawa)'],
            [$shown->getCarrierTitle(), $shown->getMethodTitle()],
        );
        self::assertSame(
            ['', 'Paczkomat InPost'],
            [(string)$rate->getCarrierTitle(), $rate->getMethodTitle()],
            'The rate itself stays as it is.',
        );
    }

    public function testWithoutAPointSelectedForTheMethodTheTitleStays(): void
    {
        $shown = $this->createPlugin('polkurier_DPD_POINT')->afterGetShippingAddressRate(
            $this->createStub(Overview::class),
            $this->createRate('polkurier', 'INPOST_PACZKOMAT', 'Paczkomat InPost'),
            $this->createAddress(),
        );

        self::assertSame('Paczkomat InPost', $shown->getMethodTitle());
    }

    public function testALabelTooLongForTheOrderIsLeftOutAsOnTheOrder(): void
    {
        $described = 'WAW01A (' . \str_repeat('Prosta 1, Warszawa ', 15) . ')';

        $shown = $this->createPlugin('polkurier_INPOST_PACZKOMAT', $described)->afterGetShippingAddressRate(
            $this->createStub(Overview::class),
            $this->createRate('polkurier', 'INPOST_PACZKOMAT', 'Paczkomat InPost'),
            $this->createAddress(),
        );

        self::assertSame('Paczkomat InPost, pickup point WAW01A', $shown->getMethodTitle());
    }

    public function testAnotherCarriersRateIsLeftAlone(): void
    {
        $rate = $this->createRate('flatrate', 'flatrate', 'Fixed');

        self::assertSame($rate, $this->createPlugin('polkurier_INPOST_PACZKOMAT')->afterGetShippingAddressRate(
            $this->createStub(Overview::class),
            $rate,
            $this->createAddress(),
        ));
    }

    /**
     * @param string $pointMethod the shipping method the address's point was selected for
     * @param string $described the point's code and label
     */
    private function createPlugin(
        string $pointMethod,
        string $described = 'WAW01A (Prosta 1, Warszawa)',
    ): OverviewPlugin {
        $point = $this->createStub(QuotePointInterface::class);
        $point->method('getPointId')->willReturn('WAW01A');
        $management = $this->createStub(PickupPointManagementInterface::class);
        $management->method('getSelectedPoint')->willReturnCallback(
            fn(int $cartId, string $method, ?int $addressId): ?QuotePointInterface => $cartId === 7
                && $addressId === 12 && $method === $pointMethod ? $point : null,
        );
        $management->method('describePoint')->willReturn($described);

        return new OverviewPlugin($management, new PointDescriptionBuilder($management));
    }

    private function createRate(string $carrier, string $method, string $title): Rate
    {
        /** @var Rate $rate */
        $rate = (new ObjectManager($this))->getObject(Rate::class);

        // As Magento imports a rate: its code is the shipping method.
        return $rate->setCode($carrier . '_' . $method)->setCarrier($carrier)->setMethod($method)
            ->setMethodTitle($title)->setCarrierTitle('');
    }

    private function createAddress(): Address
    {
        /** @var Address $address */
        $address = (new ObjectManager($this))->getObject(Address::class);
        $address->setId(12);

        return $address->setQuoteId(7);
    }
}
