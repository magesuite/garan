<?php

declare(strict_types=1);

namespace MageSuite\Garan\Test\Integration\Model\Indexer;

#[\Magento\TestFramework\Fixture\DbIsolation(true)]
class ProductLabelTest extends \PHPUnit\Framework\TestCase
{
    protected ?\MageSuite\Garan\Test\Integration\GaranTestFixtureBuilder $fixtureBuilder = null;

    protected ?\Magento\Catalog\Api\ProductRepositoryInterface $productRepository = null;

    protected ?\Magento\TestFramework\Fixture\DataFixtureStorage $fixtures = null;

    protected ?\Magento\Catalog\Model\ProductCategoryList $productCategoryList = null;

    protected function setUp(): void
    {
        $objectManager = \Magento\TestFramework\Helper\Bootstrap::getObjectManager();

        $this->fixtureBuilder = $objectManager->get(\MageSuite\Garan\Test\Integration\GaranTestFixtureBuilder::class);
        $this->productRepository = $objectManager->get(\Magento\Catalog\Api\ProductRepositoryInterface::class);
        $this->fixtures = $objectManager->get(\Magento\TestFramework\Fixture\DataFixtureStorageManager::class)->getStorage();
        $this->productCategoryList = $objectManager->get(\Magento\Catalog\Model\ProductCategoryList::class);
    }

    protected function tearDown(): void
    {
        $this->fixtureBuilder->rollback();

        parent::tearDown();
    }

    #[\Magento\TestFramework\Fixture\DataFixture(\Magento\Catalog\Test\Fixture\Category::class, as: 'category')]
    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\Catalog\Test\Fixture\Product::class,
        ['category_ids' => ['$category.id$']],
        as: 'product'
    )]
    #[\Magento\TestFramework\Fixture\DbIsolation(false)]
    public function testFullReindexBuildsIndexForMatchingProducts(): void
    {
        $category = $this->fixtures->get('category');
        $product = $this->fixtures->get('product');
        $this->fixtureBuilder->registerIndexCleanup((int)$product->getId());

        $labelType = $this->fixtureBuilder->createLabelType('garan_indexer_full_test', 'Test Label Type');
        $this->fixtureBuilder->createCategoryRule('Full reindex rule', [
            'labelTypeId' => (int)$labelType->getId(),
            'categoryId' => (int)$category->getId(),
        ]);

        $this->fixtureBuilder->reindexAll();

        $this->assertSame(
            (int)$labelType->getId(),
            $this->fixtureBuilder->getLabelTypeIdFromIndex((int)$product->getId(), 1)
        );
    }

    #[\Magento\TestFramework\Fixture\DataFixture(\Magento\Catalog\Test\Fixture\Category::class, as: 'category')]
    #[\Magento\TestFramework\Fixture\DataFixture(\Magento\Catalog\Test\Fixture\Product::class, as: 'product')]
    #[\Magento\TestFramework\Fixture\DbIsolation(false)]
    public function testRowLevelReindexPicksUpProductChanges(): void
    {
        $category = $this->fixtures->get('category');
        $product = $this->fixtures->get('product');
        $this->fixtureBuilder->registerIndexCleanup((int)$product->getId());

        $labelType = $this->fixtureBuilder->createLabelType('garan_indexer_row_test', 'Test Label Type');
        $this->fixtureBuilder->createCategoryRule('Row reindex rule', [
            'labelTypeId' => (int)$labelType->getId(),
            'categoryId' => (int)$category->getId(),
        ]);

        $this->fixtureBuilder->reindexAll();
        $this->assertNull($this->fixtureBuilder->getLabelTypeIdFromIndex((int)$product->getId(), 1));

        $product = $this->productRepository->get($product->getSku());
        $product->setCategoryIds([(int)$category->getId()]);
        $this->productRepository->save($product);

        // The category_ids rule condition reads category assignment via
        // Magento\Catalog\Model\ProductCategoryList, which memoizes per product id for the life of
        // the instance (see its ResetAfterRequestInterface::_resetState()). The earlier reindexAll()
        // call above already queried and cached "no categories" for this product id; a real
        // follow-up HTTP/cron request reindexing later would get a fresh instance for free, so reset
        // it explicitly here to reproduce that instead of chasing this test's own stale in-process cache.
        $this->productCategoryList->_resetState();

        $this->fixtureBuilder->reindexList([(int)$product->getId()]);

        $this->assertSame(
            (int)$labelType->getId(),
            $this->fixtureBuilder->getLabelTypeIdFromIndex((int)$product->getId(), 1)
        );
    }

    #[\Magento\TestFramework\Fixture\DataFixture(\Magento\Catalog\Test\Fixture\Category::class, as: 'category')]
    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\Catalog\Test\Fixture\Product::class,
        ['category_ids' => ['$category.id$']],
        as: 'product'
    )]
    #[\Magento\TestFramework\Fixture\DbIsolation(false)]
    public function testFullReindexRemovesStaleRowsWhenRuleIsDeactivated(): void
    {
        $category = $this->fixtures->get('category');
        $product = $this->fixtures->get('product');
        $this->fixtureBuilder->registerIndexCleanup((int)$product->getId());

        $labelType = $this->fixtureBuilder->createLabelType('garan_indexer_stale_test', 'Test Label Type');
        $rule = $this->fixtureBuilder->createCategoryRule('To be deactivated', [
            'labelTypeId' => (int)$labelType->getId(),
            'categoryId' => (int)$category->getId(),
        ]);

        $this->fixtureBuilder->reindexAll();
        $this->assertNotNull($this->fixtureBuilder->getLabelTypeIdFromIndex((int)$product->getId(), 1));

        $this->fixtureBuilder->deactivateRule($rule);
        $this->fixtureBuilder->reindexAll();

        $this->assertNull($this->fixtureBuilder->getLabelTypeIdFromIndex((int)$product->getId(), 1));
    }
}
