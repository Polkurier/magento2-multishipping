<?php
/**
 * Copyright (c) 2026 Polkurier.pl
 * Licensed under the MIT License, see LICENSE.md
 */
declare(strict_types=1);

namespace Polkurier\Multishipping\Test\Unit\Observer;

use Magento\Framework\Event;
use Magento\Framework\Event\Observer;
use Magento\Framework\TestFramework\Unit\Helper\ObjectManager;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\Address;
use Magento\Sales\Model\Order;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Polkurier\Multishipping\Model\PointDescriptionBuilder;
use Polkurier\Multishipping\Observer\DescribePickupPointObserver;
use Polkurier\Shipping\Api\Data\QuotePointInterface;
use Polkurier\Shipping\Api\PickupPointManagementInterface;
use Psr\Log\LoggerInterface;

#[CoversClass(DescribePickupPointObserver::class)]
#[CoversClass(PointDescriptionBuilder::class)]
#[AllowMockObjectsWithoutExpectations]
class DescribePickupPointObserverTest extends TestCase
{
    public function testEachOrderNamesThePointSelectedForItsAddress(): void
    {
        $order = $this->createOrder();

        $this->createObserver('WAW01A (Prosta 1, Warszawa)')->execute($this->createEvent($order, 12));

        self::assertSame(
            'Paczkomat InPost, pickup point WAW01A (Prosta 1, Warszawa)',
            $order->getShippingDescription(),
        );
    }

    public function testAnAddressTooLongForTheColumnIsLeftOutButNotThePoint(): void
    {
        $order = $this->createOrder();

        $this->createObserver('WAW01A (' . \str_repeat('x', 300) . ')')->execute($this->createEvent($order, 12));

        self::assertSame('Paczkomat InPost, pickup point WAW01A', $order->getShippingDescription());
    }

    public function testWithoutAPointSelectedForTheAddressNothingChanges(): void
    {
        $order = $this->createOrder();

        $this->createObserver('WAW01A')->execute($this->createEvent($order, 13));

        self::assertSame('Paczkomat InPost', $order->getShippingDescription());
    }

    private function createObserver(string $described): DescribePickupPointObserver
    {
        $point = $this->createStub(QuotePointInterface::class);
        $point->method('getPointId')->willReturn('WAW01A');
        $management = $this->createStub(PickupPointManagementInterface::class);
        $management->method('getSelectedPoint')->willReturnCallback(
            fn(int $cartId, string $method, ?int $addressId): ?QuotePointInterface => $cartId === 7
                && $method === 'polkurier_INPOST_PACZKOMAT' && $addressId === 12 ? $point : null,
        );
        $management->method('describePoint')->willReturn($described);

        return new DescribePickupPointObserver(
            $management,
            new PointDescriptionBuilder($management),
            $this->createStub(LoggerInterface::class),
        );
    }

    private function createOrder(): Order
    {
        /** @var Order $order */
        $order = (new ObjectManager($this))->getObject(Order::class);

        return $order->setShippingMethod('polkurier_INPOST_PACZKOMAT')->setShippingDescription('Paczkomat InPost');
    }

    private function createEvent(Order $order, int $addressId): Observer
    {
        $quote = $this->createStub(Quote::class);
        $quote->method('getId')->willReturn(7);
        $address = $this->createStub(Address::class);
        $address->method('getId')->willReturn($addressId);
        $address->method('getQuote')->willReturn($quote);

        return new Observer(['event' => new Event(['order' => $order, 'address' => $address])]);
    }
}
