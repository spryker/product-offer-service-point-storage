<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Zed\ProductOfferServicePointStorage\Business\Writer\ProductOfferService;

use Generated\Shared\Transfer\ProductOfferServiceCollectionTransfer;
use Generated\Shared\Transfer\ProductOfferServiceConditionsTransfer;
use Generated\Shared\Transfer\ProductOfferServiceCriteriaTransfer;
use Orm\Zed\ProductOfferServicePoint\Persistence\Map\SpyProductOfferServiceTableMap;
use Spryker\Zed\ProductOfferServicePointStorage\Business\Writer\ProductOfferServiceStorageWriterInterface;
use Spryker\Zed\ProductOfferServicePointStorage\Dependency\Facade\ProductOfferServicePointStorageToEventBehaviorFacadeInterface;
use Spryker\Zed\ProductOfferServicePointStorage\Dependency\Facade\ProductOfferServicePointStorageToProductOfferServicePointFacadeInterface;

class ProductOfferServiceStorageByProductOfferServiceEventsWriter implements ProductOfferServiceStorageByProductOfferServiceEventsWriterInterface
{
    public function __construct(
        protected ProductOfferServicePointStorageToEventBehaviorFacadeInterface $eventBehaviorFacade,
        protected ProductOfferServicePointStorageToProductOfferServicePointFacadeInterface $productOfferServicePointFacade,
        protected ProductOfferServiceStorageWriterInterface $productOfferServiceStorageWriter,
    ) {
    }

    /**
     * @param list<\Generated\Shared\Transfer\EventEntityTransfer> $eventEntityTransfers
     */
    public function writeProductOfferServiceStorageCollectionByProductOfferServiceEvents(array $eventEntityTransfers): void
    {
        $productOfferIds = $this->eventBehaviorFacade->getEventTransferForeignKeys(
            $eventEntityTransfers,
            SpyProductOfferServiceTableMap::COL_FK_PRODUCT_OFFER,
        );

        $this->productOfferServiceStorageWriter->writeProductOfferServiceStorageCollection($productOfferIds);
    }

    /**
     * @param list<\Generated\Shared\Transfer\EventEntityTransfer> $eventEntityTransfers
     */
    public function writeProductOfferServiceStorageCollectionByProductOfferServicePublishEvents(array $eventEntityTransfers): void
    {
        $productOfferServiceIds = array_values(array_filter($this->eventBehaviorFacade->getEventTransferIds($eventEntityTransfers)));

        if ($productOfferServiceIds === []) {
            return;
        }

        $productOfferServiceCollectionTransfer = $this->getProductOfferServiceCollection($productOfferServiceIds);

        $this->productOfferServiceStorageWriter->writeProductOfferServiceStorageCollection(
            $this->extractProductOfferIdsFromProductOfferServiceCollectionTransfer($productOfferServiceCollectionTransfer),
        );
    }

    /**
     * @param list<int> $productOfferServiceIds
     */
    protected function getProductOfferServiceCollection(array $productOfferServiceIds): ProductOfferServiceCollectionTransfer
    {
        $productOfferServiceCriteriaTransfer = (new ProductOfferServiceCriteriaTransfer())->setProductOfferServiceConditions(
            (new ProductOfferServiceConditionsTransfer())
                ->setProductOfferServiceIds($productOfferServiceIds)
                ->setGroupByIdProductOffer(true),
        );

        return $this->productOfferServicePointFacade->getProductOfferServiceCollection($productOfferServiceCriteriaTransfer);
    }

    /**
     * @return list<int>
     */
    protected function extractProductOfferIdsFromProductOfferServiceCollectionTransfer(
        ProductOfferServiceCollectionTransfer $productOfferServiceCollectionTransfer
    ): array {
        $productOfferIds = [];
        foreach ($productOfferServiceCollectionTransfer->getProductOfferServices() as $productOfferServicesTransfer) {
            $productOfferIds[] = $productOfferServicesTransfer->getProductOfferOrFail()->getIdProductOfferOrFail();
        }

        return $productOfferIds;
    }
}
