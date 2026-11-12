<?php
/**
 * Copyright (c) 2026 Polkurier.pl
 * Licensed under the MIT License, see LICENSE.md
 */
declare(strict_types=1);

namespace Polkurier\Multishipping\Test\Unit\Plugin;

use Magento\Framework\DataObject;
use Magento\Multishipping\Block\Checkout\Shipping;
use Magento\Quote\Model\Quote\Address;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Polkurier\Multishipping\Block\PickupPoint;
use Polkurier\Multishipping\Plugin\ShippingStepPlugin;
use Polkurier\Shipping\Model\Carrier\Polkurier;

#[CoversClass(ShippingStepPlugin::class)]
#[AllowMockObjectsWithoutExpectations]
class ShippingStepPluginTest extends TestCase
{
    public function testThePickerFollowsEachAddresssMethods(): void
    {
        $address = $this->getMockBuilder(Address::class)->disableOriginalConstructor()->onlyMethods([])->getMock();
        $picker = $this->getMockBuilder(PickupPoint::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['setAddress', 'toHtml'])
            ->getMock();
        $picker->expects(self::once())->method('setAddress')->with($address)->willReturnSelf();
        $picker->method('toHtml')->willReturn('<picker/>');

        self::assertSame(
            '<gift/><picker/>',
            (new ShippingStepPlugin())->afterGetItemsBoxTextAfter($this->createStep($picker), '<gift/>', $address),
        );
    }

    public function testWithoutThePickerTheSlotStaysAsItWas(): void
    {
        self::assertSame(
            '<gift/>',
            (new ShippingStepPlugin())->afterGetItemsBoxTextAfter($this->createStep(false), '<gift/>', new DataObject()),
        );
    }

    public function testPolkurierMethodsGetTheDeliveryHeading(): void
    {
        $plugin = new ShippingStepPlugin();

        self::assertSame('Delivery', $plugin->afterGetCarrierName($this->createStep(false), 'Polkurier', Polkurier::CODE));
        self::assertSame('Flat Rate', $plugin->afterGetCarrierName($this->createStep(false), 'Flat Rate', 'flatrate'));
    }

    private function createStep(PickupPoint|false $picker): Shipping
    {
        $step = $this->getMockBuilder(Shipping::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getChildBlock'])
            ->getMock();
        $step->method('getChildBlock')->with('pickup_point')->willReturn($picker);

        return $step;
    }
}
