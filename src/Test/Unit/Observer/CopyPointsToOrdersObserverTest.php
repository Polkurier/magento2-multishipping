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
use Polkurier\Shipping\Api\Data\QuotePointInterface;
use Polkurier\Shipping\Api\OrderPointRepositoryInterface;
use Polkurier\Shipping\Api\PickupPointManagementInterface;
use Psr\Log\LoggerInterface;

#[CoversClass(CopyPointsToOrdersObserver::class)]
#[CoversClass(TagOrderObserver::class)]
#[AllowMockObjectsWithoutExpectations]
class CopyPointsToOrdersObserverTest extends TestCase
{
    /**
     * @var array<int, string> the point copied to each order, by order id
     */
    private array $copied = [];

    public function testEachOrderGetsThePointSelectedForItsAddressAndMethod(): void
    {
        $orders = [
            $this->createOrder(101, 11, 'polkurier_INPOST_PACZKOMAT'),
            $this->createOrder(102, 12, 'flatrate_flatrate'),
            $this->createOrder(103, 13, 'polkurier_DPD'),
        ];

        $this->createObserver(
            [11 => 'polkurier_INPOST_PACZKOMAT', 12 => 'polkurier_INPOST_PACZKOMAT'],
            $this->createStub(LoggerInterface::class),
        )->execute(new Observer(['event' => new Event(['orders' => $orders, 'quote' => $this->createQuote()])]));

        self::assertSame(
            [101 => 'P11'],
            $this->copied,
            'Only where the order still uses the method the point was selected for.',
        );
    }

    public function testAFailingCopyIsLoggedAndTheOtherOrdersStillGetTheirPoints(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(self::once())->method('error')->with('Pickup point not copied to the order');
        $orders = [
            $this->createOrder(101, 11, 'polkurier_INPOST_PACZKOMAT'),
            $this->createOrder(102, 12, 'polkurier_INPOST_PACZKOMAT'),
        ];

        $this->createObserver(
            [11 => 'polkurier_INPOST_PACZKOMAT', 12 => 'polkurier_INPOST_PACZKOMAT'],
            $logger,
            failFor: 101,
        )->execute(new Observer(['event' => new Event(['orders' => $orders, 'quote' => $this->createQuote()])]));

        self::assertSame([102 => 'P12'], $this->copied);
    }

    /**
     * @param array<int, string> $selected the shipping method each address's point was selected for
     */
    private function createObserver(
        array $selected,
        LoggerInterface $logger,
        ?int $failFor = null,
    ): CopyPointsToOrdersObserver {
        $management = $this->createStub(PickupPointManagementInterface::class);
        $management->method('getSelectedPoint')->willReturnCallback(
            function (int $cartId, string $method, ?int $addressId) use ($selected): ?QuotePointInterface {
                if ($cartId !== 5 || ($selected[$addressId] ?? null) !== $method) {
                    return null;
                }
                $point = $this->createStub(QuotePointInterface::class);
                $point->method('getPointId')->willReturn('P' . $addressId);

                return $point;
            },
        );
        $orderPoints = $this->createStub(OrderPointRepositoryInterface::class);
        $orderPoints->method('copyFromQuote')->willReturnCallback(
            function (QuotePointInterface $point, int $orderId) use ($failFor): void {
                if ($orderId === $failFor) {
                    throw new \RuntimeException('Deadlock found when trying to get lock');
                }
                $this->copied[$orderId] = $point->getPointId();
            },
        );

        return new CopyPointsToOrdersObserver($orderPoints, $management, $logger);
    }

    private function createQuote(): Quote
    {
        $quote = $this->createStub(Quote::class);
        $quote->method('getId')->willReturn(5);

        return $quote;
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
}
