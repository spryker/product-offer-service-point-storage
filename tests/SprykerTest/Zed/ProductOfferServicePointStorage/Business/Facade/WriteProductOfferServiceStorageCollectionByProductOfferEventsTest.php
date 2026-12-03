<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerTest\Zed\ProductOfferServicePointStorage\Business\Facade;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\EventEntityTransfer;
use Generated\Shared\Transfer\IterableProductOfferServicesCriteriaTransfer;
use Generated\Shared\Transfer\ProductConcreteTransfer;
use Generated\Shared\Transfer\ProductOfferTransfer;
use Generated\Shared\Transfer\ServicePointTransfer;
use Generated\Shared\Transfer\ServiceTransfer;
use Spryker\Zed\ProductOfferServicePointStorage\Dependency\Facade\ProductOfferServicePointStorageToProductOfferServicePointFacadeInterface;
use Spryker\Zed\ProductOfferServicePointStorage\ProductOfferServicePointStorageDependencyProvider;
use SprykerTest\Zed\ProductOfferServicePointStorage\ProductOfferServicePointStorageBusinessTester;
use SprykerTest\Zed\Testify\Helper\Business\BusinessHelperTrait;

/**
 * Auto-generated group annotations
 *
 * @group SprykerTest
 * @group Zed
 * @group ProductOfferServicePointStorage
 * @group Business
 * @group Facade
 * @group WriteProductOfferServiceStorageCollectionByProductOfferEventsTest
 * Add your own group annotations below this line
 */
class WriteProductOfferServiceStorageCollectionByProductOfferEventsTest extends Unit
{
    use BusinessHelperTrait;

    /**
     * @var string
     */
    protected const FAKE_PRODUCT_OFFER_ID = -1;

    /**
     * @uses \Spryker\Shared\ProductOffer\ProductOfferConfig::STATUS_APPROVED
     *
     * @var string
     */
    protected const PRODUCT_OFFER_APPROVAL_STATUS_APPROVED = 'approved';

    /**
     * @var \SprykerTest\Zed\ProductOfferServicePointStorage\ProductOfferServicePointStorageBusinessTester
     */
    protected ProductOfferServicePointStorageBusinessTester $tester;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tester->ensureProductOfferServiceStorageTableAndRelationsAreEmpty();
        $this->tester->setDependencies();
    }

    /**
     * @dataProvider \SprykerTest\Zed\ProductOfferServicePointStorage\ProductOfferServicePointStorageBusinessTester::getProductOfferServiceDataProvider
     *
     * @param list<string> $productOfferStoreNames
     * @param array<string, mixed> $productData
     * @param array<string, mixed> $productOfferData
     * @param list<string> $servicePointStoreNames
     * @param array<string, mixed> $servicePointData
     * @param array<string, mixed> $servicesData
     * @param list<string> $productOfferServiceDataStoreNames
     * @param array<string, mixed> $productOfferServiceData
     * @param string $expectedProductOfferReference
     * @param int $expectedCount
     * @param string $expectedStore
     * @param array<string, mixed> $expectedData
     *
     * @return void
     */
    public function testWriteProductOfferServiceStorageCollectionByProductOfferEvents(
        array $productOfferStoreNames,
        array $productData,
        array $productOfferData,
        array $servicePointStoreNames,
        array $servicePointData,
        array $servicesData,
        array $productOfferServiceDataStoreNames,
        array $productOfferServiceData,
        string $expectedProductOfferReference,
        int $expectedCount,
        string $expectedStore,
        array $expectedData
    ): void {
        // Arrange
        [$productOfferTransfer] = $this->tester->createDataForProductServicePointPublishing(
            $productOfferStoreNames,
            $productData,
            $productOfferData,
            $servicePointStoreNames,
            $servicePointData,
            $servicesData,
            $productOfferServiceDataStoreNames,
            $productOfferServiceData,
        );

        $eventEntityTransfers = [
            (new EventEntityTransfer())->setId($productOfferTransfer->getIdProductOfferOrFail()),
        ];

        // Act
        $this->tester->getFacade()->writeProductOfferServiceStorageCollectionByProductOfferEvents($eventEntityTransfers);

        // Assert
        $productOfferServiceStorageEntities = $this->tester->getProductOfferServiceStorageEntitiesByProductOfferReference(
            $productOfferTransfer->getProductOfferReferenceOrFail(),
        );

        $this->assertCount($expectedCount, $productOfferServiceStorageEntities);
        if (!$expectedCount) {
            return;
        }

        $this->tester->assertProductOfferServiceStorageData(
            $productOfferServiceStorageEntities[0],
            $expectedStore,
            $expectedData,
        );
    }

    public function testShouldPublishProductOffersFromAllBatchesWhenProductOfferServicesAreReadInSeveralBatches(): void
    {
        // Arrange
        $productOfferTransfers = [$this->createActiveProductOfferWithService(), $this->createActiveProductOfferWithService()];

        $productOfferServicePointFacade = $this->tester->getLocator()->productOfferServicePoint()->facade();
        $productOfferServicePointFacadeMock = $this->createMock(ProductOfferServicePointStorageToProductOfferServicePointFacadeInterface::class);
        $productOfferServicePointFacadeMock->method('iterateProductOfferServices')->willReturnCallback(
            function (IterableProductOfferServicesCriteriaTransfer $iterableProductOfferServicesCriteriaTransfer) use ($productOfferServicePointFacade): array {
                $batches = [];
                foreach ($iterableProductOfferServicesCriteriaTransfer->getIterableProductOfferServicesConditionsOrFail()->getProductOfferIds() as $idProductOffer) {
                    $singleProductOfferCriteriaTransfer = (new IterableProductOfferServicesCriteriaTransfer())->fromArray(
                        $iterableProductOfferServicesCriteriaTransfer->toArray(),
                        true,
                    );
                    $singleProductOfferCriteriaTransfer->getIterableProductOfferServicesConditionsOrFail()->setProductOfferIds([$idProductOffer]);
                    foreach ($productOfferServicePointFacade->iterateProductOfferServices($singleProductOfferCriteriaTransfer) as $batch) {
                        $batches[] = $batch;
                    }
                }

                return $batches;
            },
        );
        $this->tester->setDependency(
            ProductOfferServicePointStorageDependencyProvider::FACADE_PRODUCT_OFFER_SERVICE_POINT,
            $productOfferServicePointFacadeMock,
        );

        $eventEntityTransfers = [];
        foreach ($productOfferTransfers as $productOfferTransfer) {
            $eventEntityTransfers[] = (new EventEntityTransfer())->setId($productOfferTransfer->getIdProductOfferOrFail());
        }

        // Act
        $this->tester->getFacade()->writeProductOfferServiceStorageCollectionByProductOfferEvents($eventEntityTransfers);

        // Assert
        foreach ($productOfferTransfers as $productOfferTransfer) {
            $this->assertCount(
                1,
                $this->tester->getProductOfferServiceStorageEntitiesByProductOfferReference($productOfferTransfer->getProductOfferReferenceOrFail()),
            );
        }
    }

    public function testShouldNotPublishWhenProductOfferIdsAreNotProvided(): void
    {
        // Arrange
        $productOfferServicePointFacade = $this->tester->createProductOfferServicePointFacadeMock();
        $this->tester->setDependency(ProductOfferServicePointStorageDependencyProvider::FACADE_PRODUCT_OFFER_SERVICE_POINT, $productOfferServicePointFacade);

        // Assert
        $productOfferServicePointFacade->expects($this->never())->method('iterateProductOfferServices');

        // Act
        $this->tester->getFacade()->writeProductOfferServiceStorageCollectionByProductOfferEvents([new EventEntityTransfer()]);
    }

    public function testShouldNotPublishWhenProductOfferDoesNotExist(): void
    {
        // Arrange
        $productOfferServiceStorageWriterMock = $this->tester->createProductOfferServiceStorageWriterMock();
        $this->getBusinessHelper()->mockFactoryMethod('createProductOfferServiceStorageWriter', $productOfferServiceStorageWriterMock);
        $eventTransfers = [
            (new EventEntityTransfer())->setId(static::FAKE_PRODUCT_OFFER_ID),
        ];

        // Assert
        $productOfferServiceStorageWriterMock->expects($this->once())->method('writeProductOfferServiceStorageCollection');

        // Act
        $this->tester->getFacade()->writeProductOfferServiceStorageCollectionByProductOfferEvents($eventTransfers);
    }

    protected function createActiveProductOfferWithService(): ProductOfferTransfer
    {
        [$productOfferTransfer] = $this->tester->createDataForProductServicePointPublishing(
            [ProductOfferServicePointStorageBusinessTester::STORE_NAME_DE],
            [ProductConcreteTransfer::IS_ACTIVE => true],
            [
                ProductOfferTransfer::IS_ACTIVE => true,
                ProductOfferTransfer::APPROVAL_STATUS => static::PRODUCT_OFFER_APPROVAL_STATUS_APPROVED,
            ],
            [ProductOfferServicePointStorageBusinessTester::STORE_NAME_DE],
            [ServicePointTransfer::IS_ACTIVE => true],
            [[ServiceTransfer::IS_ACTIVE => true]],
            [],
            [],
        );

        return $productOfferTransfer;
    }
}
