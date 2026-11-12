<?php
/**
 * Copyright (c) 2026 Polkurier.pl
 * Licensed under the MIT License, see LICENSE.md
 */
declare(strict_types=1);

namespace Polkurier\Multishipping\Test\Unit\Observer;

use Magento\Framework\DataObject;
use Magento\Framework\Event;
use Magento\Framework\Event\Observer;
use Magento\Quote\Model\Quote\Address;
use Magento\Sales\Model\Order;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Polkurier\Multishipping\Observer\TagOrderObserver;

#[CoversClass(TagOrderObserver::class)]
#[AllowMockObjectsWithoutExpectations]
class TagOrderObserverTest extends TestCase
{
    public function testTheOrderRemembersTheAddressItWasMadeFor(): void
    {
        $order = $this->getMockBuilder(Order::class)->disableOriginalConstructor()->onlyMethods([])->getMock();
        $address = $this->getMockBuilder(Address::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getId'])
            ->getMock();
        $address->method('getId')->willReturn('12');

        (new TagOrderObserver())->execute($this->createObserver($order, $address));

        self::assertSame(12, $order->getData(TagOrderObserver::FIELD_QUOTE_ADDRESS_ID));
    }

    public function testWithoutAnOrderAndAnAddressNothingIsTagged(): void
    {
        $order = $this->getMockBuilder(Order::class)->disableOriginalConstructor()->onlyMethods([])->getMock();

        (new TagOrderObserver())->execute($this->createObserver($order, new DataObject(['id' => 12])));

        self::assertNull($order->getData(TagOrderObserver::FIELD_QUOTE_ADDRESS_ID));
    }

    private function createObserver(object $order, object $address): Observer
    {
        return new Observer(['event' => new Event(['order' => $order, 'address' => $address])]);
    }
}
