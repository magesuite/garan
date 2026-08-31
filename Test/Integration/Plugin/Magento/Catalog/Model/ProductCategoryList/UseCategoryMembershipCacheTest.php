<?php

declare(strict_types=1);

namespace MageSuite\Garan\Test\Integration\Plugin\Magento\Catalog\Model\ProductCategoryList;

#[\Magento\TestFramework\Fixture\DbIsolation(true)]
class UseCategoryMembershipCacheTest extends \PHPUnit\Framework\TestCase
{
    protected ?\MageSuite\Garan\Model\Indexer\ProductLabel\CategoryMembershipCache $categoryMembershipCache = null;

    protected ?\Magento\Catalog\Model\ProductCategoryList $productCategoryList = null;

    protected ?\Magento\Catalog\Api\CategoryLinkManagementInterface $categoryLinkManagement = null;

    protected ?\Magento\TestFramework\Fixture\DataFixtureStorage $fixtures = null;

    protected function setUp(): void
    {
        $objectManager = \Magento\TestFramework\Helper\Bootstrap::getObjectManager();

        $this->categoryMembershipCache = $objectManager->get(\MageSuite\Garan\Model\Indexer\ProductLabel\CategoryMembershipCache::class);
        $this->productCategoryList = $objectManager->get(\Magento\Catalog\Model\ProductCategoryList::class);
        $this->categoryLinkManagement = $objectManager->get(\Magento\Catalog\Api\CategoryLinkManagementInterface::class);
        $this->fixtures = $objectManager->get(\Magento\TestFramework\Fixture\DataFixtureStorageManager::class)->getStorage();
    }

    #[\Magento\TestFramework\Fixture\DataFixture(\Magento\Catalog\Test\Fixture\Category::class, as: 'category')]
    #[\Magento\TestFramework\Fixture\DataFixture(\Magento\Catalog\Test\Fixture\Product::class, as: 'product')]
    public function testServesThePreloadedResultInsteadOfQueryingCategoryAssignmentsAgain(): void
    {
        $category = $this->fixtures->get('category');
        $product = $this->fixtures->get('product');
        $productId = (int)$product->getId();

        $this->categoryMembershipCache->preload([$productId]);

        $this->categoryLinkManagement->assignProductToCategories($product->getSku(), [(int)$category->getId()]);

        $this->assertSame([], $this->productCategoryList->getCategoryIds($productId));
    }

    #[\Magento\TestFramework\Fixture\DataFixture(\Magento\Catalog\Test\Fixture\Category::class, as: 'category')]
    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\Catalog\Test\Fixture\Product::class,
        ['category_ids' => ['$category.id$']],
        as: 'product'
    )]
    public function testFallsThroughToTheOriginalQueryForAProductIdThatWasNeverPreloaded(): void
    {
        $category = $this->fixtures->get('category');
        $product = $this->fixtures->get('product');

        $categoryIds = $this->productCategoryList->getCategoryIds((int)$product->getId());

        $this->assertContains((int)$category->getId(), $categoryIds);
    }
}
