<?php

declare(strict_types=1);

namespace MageSuite\Garan\Test\Unit\Model;

class WarrantyLabelResolverTest extends \PHPUnit\Framework\TestCase
{
    public function testDirectOverrideWinsOverIndex(): void
    {
        $product = $this->createProduct(['garan_warranty_label' => 5]);
        $productRepository = $this->createProductRepository($product, 1);

        $labelType = $this->createLabelType([
            'id' => 5,
            'code' => 'statutory_2y',
            'category' => 'statutory',
            'durationMonths' => 24,
            'title' => '2-Year Statutory Warranty',
        ]);
        $labelTypeRepository = $this->createMock(\MageSuite\Garan\Api\LabelTypeRepositoryInterface::class);
        $labelTypeRepository->expects($this->once())->method('getById')->with(5)->willReturn($labelType);

        $productLabelIndex = $this->createMock(\MageSuite\Garan\Model\ResourceModel\ProductLabelIndex::class);
        $productLabelIndex->expects($this->never())->method('getLabelTypeId');

        $resolver = $this->createResolver([
            'productRepository' => $productRepository,
            'labelTypeRepository' => $labelTypeRepository,
            'productLabelIndex' => $productLabelIndex,
        ]);

        $warrantyLabel = $resolver->resolve(10, 1);

        $this->assertNotNull($warrantyLabel);
        $this->assertSame('statutory_2y', $warrantyLabel->getCode());
        $this->assertSame(24, $warrantyLabel->getDurationMonths());
    }

    public function testFallsBackToIndexedLabelWhenNoOverride(): void
    {
        $product = $this->createProduct([]);
        $productRepository = $this->createProductRepository($product, 1);

        $productLabelIndex = $this->createMock(\MageSuite\Garan\Model\ResourceModel\ProductLabelIndex::class);
        $productLabelIndex->expects($this->once())->method('getLabelTypeId')->with(10, 1)->willReturn(2);

        $labelType = $this->createLabelType([
            'id' => 2,
            'code' => 'voluntary_extended',
            'category' => 'voluntary',
            'durationMonths' => null,
            'title' => 'Voluntary Extended Warranty',
        ]);
        $labelTypeRepository = $this->createMock(\MageSuite\Garan\Api\LabelTypeRepositoryInterface::class);
        $labelTypeRepository->expects($this->once())->method('getById')->with(2)->willReturn($labelType);

        $resolver = $this->createResolver([
            'productRepository' => $productRepository,
            'labelTypeRepository' => $labelTypeRepository,
            'productLabelIndex' => $productLabelIndex,
        ]);

        $warrantyLabel = $resolver->resolve(10, 1);

        $this->assertNotNull($warrantyLabel);
        $this->assertSame('voluntary_extended', $warrantyLabel->getCode());
    }

    public function testReturnsNullWhenNothingIsIndexed(): void
    {
        $product = $this->createProduct([]);
        $productRepository = $this->createProductRepository($product, 1);

        $productLabelIndex = $this->createMock(\MageSuite\Garan\Model\ResourceModel\ProductLabelIndex::class);
        $productLabelIndex->method('getLabelTypeId')->willReturn(null);

        $labelTypeRepository = $this->createMock(\MageSuite\Garan\Api\LabelTypeRepositoryInterface::class);
        $labelTypeRepository->expects($this->never())->method('getById');

        $resolver = $this->createResolver([
            'productRepository' => $productRepository,
            'labelTypeRepository' => $labelTypeRepository,
            'productLabelIndex' => $productLabelIndex,
        ]);

        $this->assertNull($resolver->resolve(10, 1));
    }

    public function testMemoizesResultInRequestForSameProductAndStore(): void
    {
        $product = $this->createProduct(['garan_warranty_label' => 5]);
        $productRepository = $this->createProductRepository($product, 1);
        $productRepository->expects($this->once())->method('getById')->with(10, false, 1)->willReturn($product);

        $labelType = $this->createLabelType([
            'id' => 5,
            'code' => 'statutory_2y',
            'category' => 'statutory',
            'durationMonths' => 24,
            'title' => '2-Year Statutory Warranty',
        ]);
        $labelTypeRepository = $this->createMock(\MageSuite\Garan\Api\LabelTypeRepositoryInterface::class);
        $labelTypeRepository->method('getById')->willReturn($labelType);

        $productLabelIndex = $this->createMock(\MageSuite\Garan\Model\ResourceModel\ProductLabelIndex::class);

        $resolver = $this->createResolver([
            'productRepository' => $productRepository,
            'labelTypeRepository' => $labelTypeRepository,
            'productLabelIndex' => $productLabelIndex,
        ]);

        $first = $resolver->resolve(10, 1);
        $second = $resolver->resolve(10, 1);

        $this->assertSame($first, $second);
    }

    public function testForgetProductDropsTheCachedResultSoTheNextResolveSeesFreshData(): void
    {
        $productBeforeSave = $this->createProduct([]);
        $productAfterSave = $this->createProduct(['garan_warranty_label' => 5]);

        $productRepository = $this->createMock(\Magento\Catalog\Api\ProductRepositoryInterface::class);
        $productRepository->method('getById')->willReturnOnConsecutiveCalls($productBeforeSave, $productAfterSave);

        $labelType = $this->createLabelType([
            'id' => 5,
            'code' => 'statutory_2y',
            'category' => 'statutory',
            'durationMonths' => 24,
            'title' => '2-Year Statutory Warranty',
        ]);
        $labelTypeRepository = $this->createMock(\MageSuite\Garan\Api\LabelTypeRepositoryInterface::class);
        $labelTypeRepository->method('getById')->willReturn($labelType);

        $productLabelIndex = $this->createMock(\MageSuite\Garan\Model\ResourceModel\ProductLabelIndex::class);
        $productLabelIndex->method('getLabelTypeId')->willReturn(null);

        $resolver = $this->createResolver([
            'productRepository' => $productRepository,
            'labelTypeRepository' => $labelTypeRepository,
            'productLabelIndex' => $productLabelIndex,
        ]);

        $beforeSave = $resolver->resolve(10, 1);
        $this->assertNull($beforeSave, 'Product has no warranty override yet, so nothing should resolve.');

        // Simulates a save() happening between the two loads (e.g. an admin sets the override and
        // saves) - without forgetting the earlier (now stale) null, resolve() would keep returning
        // it from cache instead of picking up the freshly saved override.
        $resolver->forgetProduct(10);

        $afterSave = $resolver->resolve(10, 1);

        $this->assertNotNull($afterSave);
        $this->assertSame('statutory_2y', $afterSave->getCode());
    }

    public function testMemoizesLabelTypeAcrossDifferentProductsSharingIt(): void
    {
        $productA = $this->createProduct(['garan_warranty_label' => 5], 10);
        $productB = $this->createProduct(['garan_warranty_label' => 5], 20);

        $productRepository = $this->createMock(\Magento\Catalog\Api\ProductRepositoryInterface::class);
        $productRepository->method('getById')->willReturnMap([
            [10, false, 1, $productA],
            [20, false, 1, $productB],
        ]);

        $labelType = $this->createLabelType([
            'id' => 5,
            'code' => 'statutory_2y',
            'category' => 'statutory',
            'durationMonths' => 24,
            'title' => '2-Year Statutory Warranty',
        ]);
        $labelTypeRepository = $this->createMock(\MageSuite\Garan\Api\LabelTypeRepositoryInterface::class);
        $labelTypeRepository->expects($this->once())->method('getById')->with(5)->willReturn($labelType);

        $labelTypeResource = $this->createMock(\MageSuite\Garan\Model\ResourceModel\LabelType::class);
        $labelTypeResource->expects($this->once())->method('getContentForStore')
            ->willReturn(['title' => 'Resolved Title', 'image' => null]);

        $productLabelIndex = $this->createMock(\MageSuite\Garan\Model\ResourceModel\ProductLabelIndex::class);

        $resolver = $this->createResolver([
            'productRepository' => $productRepository,
            'labelTypeRepository' => $labelTypeRepository,
            'productLabelIndex' => $productLabelIndex,
            'labelTypeResource' => $labelTypeResource,
        ]);

        $labelForA = $resolver->resolve(10, 1);
        $labelForB = $resolver->resolve(20, 1);

        $this->assertNotNull($labelForA);
        $this->assertSame($labelForA, $labelForB);
    }

    public function testBuildsImageUrlFromTheRequestedStoreNotTheCurrentOne(): void
    {
        $product = $this->createProduct(['garan_warranty_label' => 5], 10);
        $productRepository = $this->createProductRepository($product, 2);

        $labelType = $this->createLabelType([
            'id' => 5,
            'code' => 'statutory_2y',
            'category' => 'statutory',
            'durationMonths' => 24,
            'title' => '2-Year Statutory Warranty',
        ]);
        $labelTypeRepository = $this->createMock(\MageSuite\Garan\Api\LabelTypeRepositoryInterface::class);
        $labelTypeRepository->method('getById')->willReturn($labelType);

        $labelTypeResource = $this->createMock(\MageSuite\Garan\Model\ResourceModel\LabelType::class);
        $labelTypeResource->method('getContentForStore')->willReturn(['title' => 'Resolved Title', 'image' => 'label.png']);

        $productLabelIndex = $this->createMock(\MageSuite\Garan\Model\ResourceModel\ProductLabelIndex::class);

        $requestedStore = $this->createMock(\Magento\Store\Model\Store::class);
        $requestedStore->method('getBaseUrl')->willReturn('https://requested-store.test/media/');

        $storeManager = $this->createMock(\Magento\Store\Model\StoreManagerInterface::class);
        $storeManager->method('getStore')->with(2)->willReturn($requestedStore);

        $resolver = $this->createResolver([
            'productRepository' => $productRepository,
            'labelTypeRepository' => $labelTypeRepository,
            'productLabelIndex' => $productLabelIndex,
            'labelTypeResource' => $labelTypeResource,
            'storeManager' => $storeManager,
        ]);

        $warrantyLabel = $resolver->resolve(10, 2);

        $this->assertNotNull($warrantyLabel);
        $this->assertSame('https://requested-store.test/media/garan/label_type/label.png', $warrantyLabel->getImageUrl());
    }

    public function testReusesTheResultAPluginResolvedDuringTheProductLoadInsteadOfRecomputingIt(): void
    {
        $product = $this->createProduct([]);

        $labelType = $this->createLabelType([
            'id' => 2,
            'code' => 'voluntary_extended',
            'category' => 'voluntary',
            'durationMonths' => null,
            'title' => 'Voluntary Extended Warranty',
        ]);
        $labelTypeRepository = $this->createMock(\MageSuite\Garan\Api\LabelTypeRepositoryInterface::class);
        $labelTypeRepository->method('getById')->willReturn($labelType);

        $productLabelIndex = $this->createMock(\MageSuite\Garan\Model\ResourceModel\ProductLabelIndex::class);
        $productLabelIndex->expects($this->once())->method('getLabelTypeId')->with(10, 1)->willReturn(2);

        $productRepository = $this->createMock(\Magento\Catalog\Api\ProductRepositoryInterface::class);

        $resolver = $this->createResolver([
            'productRepository' => $productRepository,
            'labelTypeRepository' => $labelTypeRepository,
            'productLabelIndex' => $productLabelIndex,
        ]);

        // Simulates ProductRepositoryInterface's own after-plugin (AddWarrantyLabelExtensionAttribute)
        // resolving straight from the product instance it was just handed, instead of calling
        // resolve() again (which would re-enter getById() and recurse without bound). Without
        // resolve() reusing that cached result, resolving the label type from the index below would
        // run a second time.
        $productRepository->method('getById')->willReturnCallback(
            function () use ($resolver, $product) {
                $resolver->resolveForProduct($product, 1);

                return $product;
            }
        );

        $warrantyLabel = $resolver->resolve(10, 1);

        $this->assertNotNull($warrantyLabel);
        $this->assertSame('voluntary_extended', $warrantyLabel->getCode());
    }

    /**
     * @param array{
     *     productRepository: \Magento\Catalog\Api\ProductRepositoryInterface,
     *     labelTypeRepository: \MageSuite\Garan\Api\LabelTypeRepositoryInterface,
     *     productLabelIndex: \MageSuite\Garan\Model\ResourceModel\ProductLabelIndex,
     *     labelTypeResource?: \MageSuite\Garan\Model\ResourceModel\LabelType,
     *     storeManager?: \Magento\Store\Model\StoreManagerInterface
     * } $dependencies
     */
    protected function createResolver(array $dependencies): \MageSuite\Garan\Model\WarrantyLabelResolver
    {
        $labelTypeResource = $dependencies['labelTypeResource'] ?? null;

        if ($labelTypeResource === null) {
            $labelTypeResource = $this->createMock(\MageSuite\Garan\Model\ResourceModel\LabelType::class);
            $labelTypeResource->method('getContentForStore')->willReturn(['title' => 'Resolved Title', 'image' => null]);
        }

        $warrantyLabelFactory = $this->createMock(\MageSuite\Garan\Api\Data\WarrantyLabelInterfaceFactory::class);
        $warrantyLabelFactory->method('create')->willReturnCallback(
            fn (array $data) => new \MageSuite\Garan\Model\WarrantyLabel(
                $data['code'],
                $data['category'],
                $data['durationMonths'],
                $data['title'],
                $data['imageUrl']
            )
        );

        $storeManager = $dependencies['storeManager'] ?? null;

        if ($storeManager === null) {
            $store = $this->createMock(\Magento\Store\Api\Data\StoreInterface::class);
            $store->method('getId')->willReturn(1);
            $storeManager = $this->createMock(\Magento\Store\Model\StoreManagerInterface::class);
            $storeManager->method('getStore')->willReturn($store);
        }

        $logger = $this->createMock(\Psr\Log\LoggerInterface::class);

        return new \MageSuite\Garan\Model\WarrantyLabelResolver(
            $dependencies['productRepository'],
            $dependencies['labelTypeRepository'],
            $labelTypeResource,
            $dependencies['productLabelIndex'],
            $warrantyLabelFactory,
            $storeManager,
            $logger
        );
    }

    protected function createProduct(array $data, int $productId = 10): \Magento\Catalog\Model\Product
    {
        $product = $this->createMock(\Magento\Catalog\Model\Product::class);
        $product->method('getData')->willReturnCallback(fn (string $key) => $data[$key] ?? null);
        $product->method('getId')->willReturn($productId);

        return $product;
    }

    protected function createProductRepository(
        \Magento\Catalog\Api\Data\ProductInterface $product,
        int $storeId,
        int $productId = 10
    ): \Magento\Catalog\Api\ProductRepositoryInterface {
        $productRepository = $this->createMock(\Magento\Catalog\Api\ProductRepositoryInterface::class);
        $productRepository->method('getById')->with($productId, false, $storeId)->willReturn($product);

        return $productRepository;
    }

    /**
     * @param array{id: int, code: string, category: string, durationMonths: ?int, title: string} $data
     */
    protected function createLabelType(array $data): \MageSuite\Garan\Api\Data\LabelTypeInterface
    {
        $labelType = $this->createMock(\MageSuite\Garan\Api\Data\LabelTypeInterface::class);
        $labelType->method('getId')->willReturn($data['id']);
        $labelType->method('getCode')->willReturn($data['code']);
        $labelType->method('getCategory')->willReturn($data['category']);
        $labelType->method('getDurationMonths')->willReturn($data['durationMonths']);
        $labelType->method('isActive')->willReturn(true);
        $labelType->method('getTitle')->willReturn($data['title']);

        return $labelType;
    }
}
