<?php
/**
 * Copyright (c) 2026 Polkurier.pl
 * Licensed under the MIT License, see LICENSE.md
 */
declare(strict_types=1);

namespace Polkurier\Multishipping\Test\Unit\ViewModel;

use Magento\Framework\Exception\LocalizedException;
use Magento\Multishipping\Model\Checkout\Type\Multishipping;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\Address;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Polkurier\Multishipping\ViewModel\PointRefusedCod;
use Polkurier\Shipping\Api\Data\QuotePointInterface;
use Polkurier\Shipping\Api\PickupPointManagementInterface;

#[CoversClass(PointRefusedCod::class)]
#[AllowMockObjectsWithoutExpectations]
class PointRefusedCodTest extends TestCase
{
    /**
     * @var array<int, bool|LocalizedException> by address: whether its point refuses cash on delivery
     */
    private array $refused = [];

    public function testTheNoteShowsWhenAnAddresssPointRefusesCash(): void
    {
        $this->refused = [11 => false, 12 => true];
        self::assertTrue($this->createViewModel()->isRefused());

        $this->refused = [11 => false];
        self::assertFalse($this->createViewModel()->isRefused());
    }

    public function testWhatPolkurierCantConfirmIsntSaid(): void
    {
        $this->refused = [11 => new LocalizedException(__('Polkurier didn\'t answer.'))];

        self::assertFalse($this->createViewModel()->isRefused());
    }

    private function createViewModel(): PointRefusedCod
    {
        $addresses = [];
        foreach ([11, 12] as $id) {
            $address = $this->createStub(Address::class);
            $address->method('getId')->willReturn($id);
            $address->method('getShippingMethod')->willReturn('polkurier_INPOST_PACZKOMAT');
            $addresses[] = $address;
        }
        $quote = $this->createStub(Quote::class);
        $quote->method('getId')->willReturn(5);
        $quote->method('getAllShippingAddresses')->willReturn($addresses);
        $checkout = $this->createStub(Multishipping::class);
        $checkout->method('getQuote')->willReturn($quote);
        $management = $this->createStub(PickupPointManagementInterface::class);
        $management->method('getSelectedPoint')->willReturnCallback(
            function (int $cartId, string $method, ?int $addressId): ?QuotePointInterface {
                if (!isset($this->refused[$addressId])) {
                    return null;
                }
                $point = $this->createStub(QuotePointInterface::class);
                $point->method('getQuoteAddressId')->willReturn($addressId);

                return $point;
            },
        );
        $management->method('isCodRefused')->willReturnCallback(function (QuotePointInterface $point): bool {
            $refused = $this->refused[$point->getQuoteAddressId()];
            if ($refused instanceof LocalizedException) {
                throw $refused;
            }

            return $refused;
        });

        return new PointRefusedCod($checkout, $management);
    }
}
