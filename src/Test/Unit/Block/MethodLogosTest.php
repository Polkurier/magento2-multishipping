<?php
/**
 * Copyright (c) 2026 Polkurier.pl
 * Licensed under the MIT License, see LICENSE.md
 */
declare(strict_types=1);

namespace Polkurier\Multishipping\Test\Unit\Block;

use Magento\Framework\TestFramework\Unit\Helper\ObjectManager;
use Magento\Multishipping\Model\Checkout\Type\Multishipping;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\Address;
use Magento\Quote\Model\Quote\Address\Rate;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Polkurier\Multishipping\Block\MethodLogos;
use Polkurier\Shipping\Api\CarrierLogoProviderInterface;

#[CoversClass(MethodLogos::class)]
#[AllowMockObjectsWithoutExpectations]
class MethodLogosTest extends TestCase
{
    public function testTheMethodsOfferedWithALogoGetIt(): void
    {
        $addresses = [];
        foreach ([['polkurier_DPD', 'polkurier_UPS'], ['polkurier_DPD']] as $methods) {
            $address = $this->createStub(Address::class);
            $address->method('getGroupedAllShippingRates')->willReturn([
                'polkurier' => \array_map(function (string $method): Rate {
                    /** @var Rate $rate */
                    $rate = (new ObjectManager($this))->getObject(Rate::class);

                    return $rate->setCode($method);
                }, $methods),
            ]);
            $addresses[] = $address;
        }
        $quote = $this->createStub(Quote::class);
        $quote->method('getAllShippingAddresses')->willReturn($addresses);
        $checkout = $this->createStub(Multishipping::class);
        $checkout->method('getQuote')->willReturn($quote);
        $logos = $this->createStub(CarrierLogoProviderInterface::class);
        $logos->method('getLogoUrl')->willReturnCallback(
            fn(string $method, ?int $storeId): ?string => $method === 'polkurier_DPD' && $storeId === 1
                ? 'https://shop.example/media/dpd.png'
                : null,
        );
        $store = $this->createStub(Store::class);
        $store->method('getId')->willReturn(1);
        $stores = $this->createStub(StoreManagerInterface::class);
        $stores->method('getStore')->willReturn($store);

        /** @var MethodLogos $block */
        $block = (new ObjectManager($this))->getObject(MethodLogos::class, [
            'multishipping' => $checkout,
            'carrierLogoProvider' => $logos,
            'storeManager' => $stores,
        ]);

        self::assertSame(['polkurier_DPD' => 'https://shop.example/media/dpd.png'], $block->getLogos());
    }
}
