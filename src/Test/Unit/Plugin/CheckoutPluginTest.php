<?php
/**
 * Copyright (c) 2026 Polkurier.pl
 * Licensed under the MIT License, see LICENSE.md
 */
declare(strict_types=1);

namespace Polkurier\Multishipping\Test\Unit\Plugin;

use Magento\Framework\App\RequestInterface;
use Magento\Framework\Exception\InputException;
use Magento\Framework\Exception\LocalizedException;
use Magento\Multishipping\Model\Checkout\Type\Multishipping;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\Address;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Polkurier\Multishipping\Plugin\CheckoutPlugin;
use Polkurier\Shipping\Api\Data\QuotePointInterface;
use Polkurier\Shipping\Api\PickupPointManagementInterface;
use Polkurier\Webservice\Enum\Courier\PointRequirementEnum;

#[CoversClass(CheckoutPlugin::class)]
#[AllowMockObjectsWithoutExpectations]
class CheckoutPluginTest extends TestCase
{
    /**
     * @var string[] what was done with the addresses' points
     */
    private array $done = [];

    private bool $outage = false;

    /**
     * @var array<int, bool> whether a point is selected, by address
     */
    private array $selected = [];

    public function testEachAddressGetsItsOwnPointWithItsMethod(): void
    {
        $this->createPlugin(['11' => ' WAW195M '])->beforeSetShippingMethods(
            $this->createCheckout(),
            ['11' => 'polkurier_INPOST_PACZKOMAT', '12' => 'flatrate_flatrate'],
        );

        self::assertSame(
            ['select 11 polkurier_INPOST_PACZKOMAT WAW195M', 'clear 12'],
            $this->done,
            'Another carrier clears the address\'s point.',
        );
    }

    public function testAnAddressNoMethodWasSentForKeepsItsPoint(): void
    {
        $this->createPlugin(['11' => 'WAW195M'])->beforeSetShippingMethods(
            $this->createCheckout(),
            ['11' => 'polkurier_INPOST_PACZKOMAT'],
        );

        self::assertSame(['select 11 polkurier_INPOST_PACZKOMAT WAW195M'], $this->done);
    }

    public function testAMissingPointStopsTheShippingStepUnlessThePointIsOptional(): void
    {
        $this->createPlugin([])->beforeSetShippingMethods($this->createCheckout(), ['11' => 'polkurier_DPD_PICKUP']);
        self::assertSame(['clear 11'], $this->done);

        $this->expectException(InputException::class);
        $this->createPlugin([])->beforeSetShippingMethods(
            $this->createCheckout(),
            ['11' => 'polkurier_INPOST_PACZKOMAT'],
        );
    }

    public function testWhenPolkurierCantBeAskedAPointSentIsKeptAndNoneIsAskedFor(): void
    {
        $this->outage = true;

        $this->createPlugin(['11' => 'WAW195M'])->beforeSetShippingMethods(
            $this->createCheckout(),
            ['11' => 'polkurier_INPOST_PACZKOMAT', '12' => 'polkurier_INPOST_PACZKOMAT'],
        );
        $this->createPlugin([])->beforeCreateOrders($this->createCheckout());

        self::assertSame(['select 11 polkurier_INPOST_PACZKOMAT WAW195M', 'clear 12'], $this->done);
    }

    public function testTheOrdersWaitForEveryAddressThatNeedsAPoint(): void
    {
        $this->selected = [11 => true];
        $this->createPlugin([])->beforeCreateOrders($this->createCheckout());

        $this->selected = [];
        $this->expectException(InputException::class);
        $this->createPlugin([])->beforeCreateOrders($this->createCheckout());
    }

    /**
     * @param array<int|string, string> $points
     */
    private function createPlugin(array $points): CheckoutPlugin
    {
        $management = $this->createStub(PickupPointManagementInterface::class);
        $management->method('getPointRequirement')->willReturnCallback(function (string $method): PointRequirementEnum {
            if ($this->outage) {
                throw new LocalizedException(__('Polkurier didn\'t answer.'));
            }

            return match ($method) {
                'polkurier_INPOST_PACZKOMAT' => PointRequirementEnum::Required,
                'polkurier_DPD_PICKUP' => PointRequirementEnum::Optional,
                default => PointRequirementEnum::None,
            };
        });
        $management->method('selectPoint')->willReturnCallback(
            function (int $cartId, string $method, string $pointId, ?int $addressId): QuotePointInterface {
                $this->done[] = "select $addressId $method $pointId";

                return $this->createStub(QuotePointInterface::class);
            },
        );
        $management->method('clearPoint')->willReturnCallback(function (int $cartId, ?int $addressId): void {
            $this->done[] = "clear $addressId";
        });
        $management->method('getSelectedPoint')->willReturnCallback(
            fn(int $cartId, string $method, ?int $addressId): ?QuotePointInterface
                => ($this->selected[$addressId] ?? false) ? $this->createStub(QuotePointInterface::class) : null,
        );
        $request = $this->createStub(RequestInterface::class);
        $request->method('getParam')->willReturnMap([['pickup_point', [], $points]]);

        return new CheckoutPlugin($request, $management);
    }

    private function createCheckout(): Multishipping
    {
        $addresses = [];
        foreach ([11 => 'polkurier_INPOST_PACZKOMAT', 12 => 'flatrate_flatrate'] as $id => $method) {
            $address = $this->createStub(Address::class);
            $address->method('getId')->willReturn($id);
            $address->method('getShippingMethod')->willReturn($method);
            $addresses[] = $address;
        }
        $quote = $this->createStub(Quote::class);
        $quote->method('getId')->willReturn(5);
        $quote->method('getAllShippingAddresses')->willReturn($addresses);
        $checkout = $this->createStub(Multishipping::class);
        $checkout->method('getQuote')->willReturn($quote);

        return $checkout;
    }
}
