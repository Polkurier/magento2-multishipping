<?php
/**
 * Copyright (c) 2026 Polkurier.pl
 * Licensed under the MIT License, see LICENSE.md
 */
declare(strict_types=1);

namespace Polkurier\Multishipping\Test\Unit\Block;

use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\TestFramework\Unit\Helper\ObjectManager;
use Magento\Quote\Model\Quote\Address;
use Magento\Quote\Model\Quote\Address\Rate;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Polkurier\Multishipping\Block\PickupPoint;
use Polkurier\Shipping\Api\Data\QuotePointInterface;
use Polkurier\Shipping\Api\PickupPointManagementInterface;
use Polkurier\Webservice\Enum\Courier\PointRequirementEnum;

#[CoversClass(PickupPoint::class)]
#[AllowMockObjectsWithoutExpectations]
class PickupPointTest extends TestCase
{
    private bool $outage = false;

    public function testThePickerKnowsTheAddresssPointMethodsAndItsSelectedPoint(): void
    {
        $selected = $this->createStub(QuotePointInterface::class);
        $selected->method('getPointId')->willReturn('WAW195M');
        $selected->method('getPointLabel')->willReturn(null);

        self::assertSame([
            'addressId' => 12,
            'methods' => [
                'polkurier_INPOST_PACZKOMAT' => ['required' => true],
                'polkurier_DPD_PICKUP' => ['required' => false],
            ],
            'selected' => ['method' => 'polkurier_INPOST_PACZKOMAT', 'id' => 'WAW195M', 'label' => ''],
            'searchQuery' => '00-001',
        ], $this->createBlock($selected)->getWidgetConfig());
    }

    public function testWithoutAPointMethodOrWhenPolkurierCantBeAskedThereIsNoPicker(): void
    {
        self::assertNull($this->createBlock(null, ['polkurier_DPD'])->getWidgetConfig());

        $this->outage = true;
        self::assertNull($this->createBlock(null)->getWidgetConfig());
    }

    /**
     * @param string[] $methods the Polkurier methods the address is offered
     */
    private function createBlock(
        ?QuotePointInterface $selected,
        array $methods = ['polkurier_INPOST_PACZKOMAT', 'polkurier_DPD_PICKUP', 'polkurier_DPD'],
    ): PickupPoint {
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
        // Selected for the parcel locker method.
        $management->method('getSelectedPoint')->willReturnCallback(
            fn(int $cartId, string $method, ?int $addressId): ?QuotePointInterface
                => [$cartId, $method, $addressId] === [7, 'polkurier_INPOST_PACZKOMAT', 12] ? $selected : null,
        );
        $rates = \array_map(function (string $method): Rate {
            /** @var Rate $rate */
            $rate = (new ObjectManager($this))->getObject(Rate::class);

            return $rate->setCode($method);
        }, $methods);
        $address = $this->getMockBuilder(Address::class)->disableOriginalConstructor()
            ->onlyMethods(['getGroupedAllShippingRates', 'getId'])->getMock();
        $address->method('getGroupedAllShippingRates')->willReturn(['polkurier' => $rates]);
        $address->method('getId')->willReturn(12);
        $address->setQuoteId(7)->setPostcode(' 00-001 ');

        /** @var PickupPoint $block */
        $block = (new ObjectManager($this))->getObject(PickupPoint::class, [
            'pickupPointManagement' => $management,
        ]);

        return $block->setAddress($address);
    }
}
