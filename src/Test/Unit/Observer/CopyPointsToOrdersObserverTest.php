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
use Magento\Sales\Model\Order;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Polkurier\Multishipping\Observer\CopyPointsToOrdersObserver;
use Polkurier\Multishipping\Observer\TagOrderObserver;
use Polkurier\Shipping\Api\OrderPointRepositoryInterface;
use Polkurier\Shipping\Api\QuotePointRepositoryInterface;
use Polkurier\Shipping\Logger\Logger;
use Polkurier\Shipping\Model\QuotePoint;

#[CoversClass(CopyPointsToOrdersObserver::class)]
#[CoversClass(TagOrderObserver::class)]
#[AllowMockObjectsWithoutExpectations]
class CopyPointsToOrdersObserverTest extends TestCase
{
    public function testEachOrderGetsThePointOfTheAddressItWasPlacedFor(): void
    {
        $copied = [];
        $quotePoints = $this->createStub(QuotePointRepositoryInterface::class);
        $quotePoints->method('getForQuote')->willReturnCallback(
            fn(int $quoteId, int $addressId): ?QuotePoint => match ($addressId) {
                11 => $this->createPoint('INPOST_PACZKOMAT', 'WAW195M'),
                12 => $this->createPoint('INPOST_PACZKOMAT', 'KRK01M'),
                default => null,
            },
        );
        $orderPoints = $this->createStub(OrderPointRepositoryInterface::class);
        $orderPoints->method('copyFromQuote')->willReturnCallback(
            function (QuotePoint $point, int $orderId) use (&$copied): void {
                $copied[$orderId] = $point->getPointId();
            },
        );

        $orders = [
            $this->createOrder(101, 11, 'polkurier_INPOST_PACZKOMAT'),
            $this->createOrder(102, 12, 'flatrate_flatrate'),
            $this->createOrder(103, 13, 'polkurier_DPD'),
        ];
        $quote = $this->createStub(Quote::class);
        $quote->method('getId')->willReturn(5);

        (new CopyPointsToOrdersObserver($orderPoints, $quotePoints, $this->createStub(Logger::class)))->execute(
            new Observer(['event' => new Event(['orders' => $orders, 'quote' => $quote])]),
        );

        self::assertSame(
            [101 => 'WAW195M'],
            $copied,
            'Only where the order still uses the method the point was chosen for.',
        );
    }

    public function testAFailingCopyIsLoggedAndTheOtherOrdersStillGetTheirPoints(): void
    {
        $copied = [];
        $quotePoints = $this->createStub(QuotePointRepositoryInterface::class);
        $quotePoints->method('getForQuote')->willReturnCallback(
            fn(int $quoteId, int $addressId): QuotePoint => $this->createPoint('INPOST_PACZKOMAT', 'P' . $addressId),
        );
        $orderPoints = $this->createStub(OrderPointRepositoryInterface::class);
        $orderPoints->method('copyFromQuote')->willReturnCallback(
            function (QuotePoint $point, int $orderId) use (&$copied): void {
                if ($orderId === 101) {
                    throw new \RuntimeException('Deadlock found when trying to get lock');
                }
                $copied[$orderId] = $point->getPointId();
            },
        );
        $logger = $this->createMock(Logger::class);
        $logger->expects(self::once())->method('error')->with('Pickup point not copied to the order');
        $quote = $this->createStub(Quote::class);
        $quote->method('getId')->willReturn(5);
        $orders = [
            $this->createOrder(101, 11, 'polkurier_INPOST_PACZKOMAT'),
            $this->createOrder(102, 12, 'polkurier_INPOST_PACZKOMAT'),
        ];

        (new CopyPointsToOrdersObserver($orderPoints, $quotePoints, $logger))->execute(
            new Observer(['event' => new Event(['orders' => $orders, 'quote' => $quote])]),
        );

        self::assertSame([102 => 'P12'], $copied);
    }

    private function createOrder(int $id, int $addressId, string $method): Order
    {
        /** @var Order $order */
        $order = (new ObjectManager($this))->getObject(Order::class);
        $order->setEntityId($id)->setShippingMethod($method);
        $address = $this->createStub(Quote\Address::class);
        $address->method('getId')->willReturn($addressId);
        (new TagOrderObserver())->execute(
            new Observer(['event' => new Event(['order' => $order, 'address' => $address])]),
        );

        return $order;
    }

    private function createPoint(string $method, string $pointId): QuotePoint
    {
        /** @var QuotePoint $point */
        $point = (new ObjectManager($this))->getObject(QuotePoint::class);

        return $point->setMethodCode($method)->setPointId($pointId);
    }
}
