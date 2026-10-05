<?php
/**
 * Copyright (c) 2026 Polkurier.pl
 * All Rights Reserved
 */
declare(strict_types=1);

namespace Polkurier\Multishipping\Observer;

use Magento\Framework\App\RequestInterface;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Polkurier\Multishipping\Model\PostedPoints;

/**
 * Takes the pickup points posted with the multi-address shipping methods, just before the
 * controller saves the methods.
 *
 * Event: checkout_controller_multishipping_shipping_post
 */
readonly class CapturePostedPointsObserver implements ObserverInterface
{
    public function __construct(
        private PostedPoints $points,
    ) {}

    public function execute(Observer $observer): void
    {
        $request = $observer->getEvent()->getData('request');
        $this->points->setPosted($request instanceof RequestInterface ? (array)$request->getParam('pickup_point', []) : []);
    }
}
