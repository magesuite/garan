<?php

declare(strict_types=1);

namespace MageSuite\Garan\Test\Integration\Model;

#[\Magento\TestFramework\Fixture\DbIsolation(true)]
class WarrantyLabelResolverTest extends \PHPUnit\Framework\TestCase
{
    protected ?\MageSuite\Garan\Api\WarrantyLabelResolverInterface $resolver = null;

    protected ?\MageSuite\Garan\Test\Integration\GaranTestFixtureBuilder $fixtureBuilder = null;

    protected ?\Magento\Catalog\Api\ProductRepositoryInterface $productRepository = null;

    protected ?\Magento\TestFramework\Fixture\DataFixtureStorage $fixtures = null;

    protected function setUp(): void
    {
        $objectManager = \Magento\TestFramework\Helper\Bootstrap::getObjectManager();

        $this->resolver = $objectManager->get(\MageSuite\Garan\Api\WarrantyLabelResolverInterface::class);
        $this->fixtureBuilder = $objectManager->get(\MageSuite\Garan\Test\Integration\GaranTestFixtureBuilder::class);
        $this->productRepository = $objectManager->get(\Magento\Catalog\Api\ProductRepositoryInterface::class);
        $this->fixtures = $objectManager->get(\Magento\TestFramework\Fixture\DataFixtureStorageManager::class)->getStorage();
    }

    protected function tearDown(): void
    {
        $this->fixtureBuilder->rollback();

        parent::tearDown();
    }

    #[\Magento\TestFramework\Fixture\DataFixture(\Magento\Catalog\Test\Fixture\Product::class, as: 'product')]
    public function testResolvesDirectProductOverride(): void
    {
        $product = $this->fixtures->get('product');

        $labelType = $this->fixtureBuilder->createLabelType('garan_override_test', 'Override Warranty Label');

        $product = $this->productRepository->get($product->getSku());
        $product->setData(\MageSuite\Garan\Setup\Patch\Data\AddWarrantyLabelAttribute::ATTRIBUTE_CODE, $labelType->getId());
        $this->productRepository->save($product);

        $warrantyLabel = $this->resolver->resolve((int)$product->getId());

        $this->assertNotNull($warrantyLabel);
        $this->assertSame('garan_override_test', $warrantyLabel->getCode());
        $this->assertSame('Override Warranty Label', $warrantyLabel->getTitle());
    }

    #[\Magento\TestFramework\Fixture\DataFixture(\Magento\Catalog\Test\Fixture\Category::class, as: 'category')]
    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\Catalog\Test\Fixture\Product::class,
        ['category_ids' => ['$category.id$']],
        as: 'product'
    )]
    #[\Magento\TestFramework\Fixture\DbIsolation(false)]
    public function testResolvesFirstMatchingActiveRuleBySortOrder(): void
    {
        $category = $this->fixtures->get('category');
        $product = $this->fixtures->get('product');
        $this->fixtureBuilder->registerIndexCleanup((int)$product->getId());

        $lowerPriorityLabelType = $this->fixtureBuilder->createLabelType('garan_rule_low_priority', 'Low Priority Label');
        $higherPriorityLabelType = $this->fixtureBuilder->createLabelType('garan_rule_high_priority', 'High Priority Label');

        $this->fixtureBuilder->createCategoryRule('Low priority rule', [
            'labelTypeId' => (int)$lowerPriorityLabelType->getId(),
            'categoryId' => (int)$category->getId(),
            'sortOrder' => 20,
        ]);
        $this->fixtureBuilder->createCategoryRule('High priority rule', [
            'labelTypeId' => (int)$higherPriorityLabelType->getId(),
            'categoryId' => (int)$category->getId(),
            'sortOrder' => 10,
        ]);
        $this->fixtureBuilder->reindexAll();

        $warrantyLabel = $this->resolver->resolve((int)$product->getId(), 1);

        $this->assertNotNull($warrantyLabel);
        $this->assertSame('garan_rule_high_priority', $warrantyLabel->getCode());
    }

    #[\Magento\TestFramework\Fixture\DataFixture(\Magento\Catalog\Test\Fixture\Category::class, as: 'category')]
    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\Catalog\Test\Fixture\Product::class,
        ['category_ids' => ['$category.id$']],
        as: 'product'
    )]
    #[\Magento\TestFramework\Fixture\DbIsolation(false)]
    public function testResolvesRuleScopedToAllStoreViews(): void
    {
        $category = $this->fixtures->get('category');
        $product = $this->fixtures->get('product');
        $this->fixtureBuilder->registerIndexCleanup((int)$product->getId());

        $labelType = $this->fixtureBuilder->createLabelType('garan_all_store_views', 'All Store Views Label');

        // Store id 0 ("All Store Views") - a real store lookup below must still match this, same
        // convention as Magento's own CMS block/page store scoping.
        $this->fixtureBuilder->createCategoryRule('All store views rule', [
            'labelTypeId' => (int)$labelType->getId(),
            'categoryId' => (int)$category->getId(),
            'storeIds' => [0],
        ]);
        $this->fixtureBuilder->reindexAll();

        $warrantyLabel = $this->resolver->resolve((int)$product->getId(), 1);

        $this->assertNotNull($warrantyLabel);
        $this->assertSame('garan_all_store_views', $warrantyLabel->getCode());
    }

    #[\Magento\TestFramework\Fixture\DataFixture(\Magento\Catalog\Test\Fixture\Product::class, as: 'product')]
    public function testReturnsNullWhenNothingMatches(): void
    {
        $product = $this->fixtures->get('product');

        $this->assertNull($this->resolver->resolve((int)$product->getId()));
    }
}
