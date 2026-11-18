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
use Polkurier\Multishipping\Plugin\OverviewPlugin;
use Polkurier\Shipping\Api\Data\QuotePointInterface;
use Polkurier\Shipping\Api\QuotePointRepositoryInterface;
use Polkurier\Shipping\Model\PickupPoint\PointDescriptionBuilder;

#[CoversClass(OverviewPlugin::class)]
#[AllowMockObjectsWithoutExpectations]
class OverviewPluginTest extends TestCase
{
    public function testTheReviewNamesTheAddressPointUnderTheDeliveryHeading(): void
    {
        $rate = $this->createRate('polkurier', 'INPOST_PACZKOMAT', 'Paczkomat InPost');

        $shown = $this->createPlugin('INPOST_PACZKOMAT')->afterGetShippingAddressRate(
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

    public function testAPointOfAnotherMethodIsLeftOut(): void
    {
        $shown = $this->createPlugin('DPD_POINT')->afterGetShippingAddressRate(
            $this->createStub(Overview::class),
            $this->createRate('polkurier', 'INPOST_PACZKOMAT', 'Paczkomat InPost'),
            $this->createAddress(),
        );

        self::assertSame('Paczkomat InPost', $shown->getMethodTitle());
    }

    public function testAnotherCarriersRateIsLeftAlone(): void
    {
        $rate = $this->createRate('flatrate', 'flatrate', 'Fixed');

        self::assertSame($rate, $this->createPlugin('INPOST_PACZKOMAT')->afterGetShippingAddressRate(
            $this->createStub(Overview::class),
            $rate,
            $this->createAddress(),
        ));
    }

    private function createPlugin(string $pointMethod): OverviewPlugin
    {
        $point = $this->createStub(QuotePointInterface::class);
        $point->method('getMethodCode')->willReturn($pointMethod);
        $point->method('getPointId')->willReturn('WAW01A');
        $point->method('getPointLabel')->willReturn('Prosta 1, Warszawa');
        $store = $this->createStub(QuotePointRepositoryInterface::class);
        $store->method('getForQuote')->willReturn($point);

        return new OverviewPlugin($store, new PointDescriptionBuilder());
    }

    private function createRate(string $carrier, string $method, string $title): Rate
    {
        /** @var Rate $rate */
        $rate = (new ObjectManager($this))->getObject(Rate::class);

        return $rate->setCarrier($carrier)->setMethod($method)->setMethodTitle($title)->setCarrierTitle('');
    }

    private function createAddress(): Address
    {
        /** @var Address $address */
        $address = (new ObjectManager($this))->getObject(Address::class);
        $address->setId(12);

        return $address->setQuoteId(7);
    }
}
