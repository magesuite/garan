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
    #[\Magento\TestFramework\Fixture\DbIsolation(false)]
    public function testProductLevelImageAndDurationOverridesWinOverAssignedLabel(): void
    {
        $product = $this->fixtures->get('product');

        $labelType = $this->fixtureBuilder->createLabelType('garan_product_override_test', 'Product Override Test Label');
        $this->fixtureBuilder->assignLabelToProduct($product, $labelType);

        $product = $this->productRepository->get($product->getSku());
        $product->setData(
            \MageSuite\Garan\Setup\Patch\Data\AddWarrantyLabelOverrideAttributes::IMAGE_OVERRIDE_ATTRIBUTE_CODE,
            '/g/a/garan-product-override-test.png'
        );
        $product->setData(
            \MageSuite\Garan\Setup\Patch\Data\AddWarrantyLabelOverrideAttributes::DURATION_YEARS_OVERRIDE_ATTRIBUTE_CODE,
            7
        );
        $product->setData(
            \MageSuite\Garan\Setup\Patch\Data\AddWarrantyLabelTitleOverrideAttribute::TITLE_OVERRIDE_ATTRIBUTE_CODE,
            'Custom Warranty Text'
        );
        $this->productRepository->save($product);

        $warrantyLabel = $this->resolver->resolve((int)$product->getId());

        $this->assertNotNull($warrantyLabel);
        $this->assertSame('garan_product_override_test', $warrantyLabel->getCode());
        $this->assertSame('Custom Warranty Text', $warrantyLabel->getTitle());
        $this->assertSame(7, $warrantyLabel->getDurationYears());
        $this->assertStringContainsString('garan/product_override/g/a/garan-product-override-test.png', (string) $warrantyLabel->getImageUrl());
    }

    #[\Magento\TestFramework\Fixture\DataFixture(\Magento\Catalog\Test\Fixture\Product::class, as: 'product')]
    #[\Magento\TestFramework\Fixture\DbIsolation(false)]
    public function testResolveReturnsUnoverriddenLabelWhenNoProductOverridesSet(): void
    {
        $product = $this->fixtures->get('product');

        $labelType = $this->fixtureBuilder->createLabelType('garan_no_override_test', 'No Override Test Label');
        $this->fixtureBuilder->assignLabelToProduct($product, $labelType);

        $warrantyLabel = $this->resolver->resolve((int)$product->getId());

        $this->assertNotNull($warrantyLabel);
        $this->assertSame('No Override Test Label', $warrantyLabel->getTitle());
        $this->assertSame(2, $warrantyLabel->getDurationYears());
        $this->assertNull($warrantyLabel->getImageUrl());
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

        // Creating the product fixture above already loaded it once through ProductRepositoryInterface, which
        // triggers AddWarrantyLabelExtensionAttribute and resolves (and in-request-caches) a "no label" result
        // before the rules above existed. Forget it so the freshly indexed rules are actually picked up.
        $this->resolver->forgetProduct((int)$product->getId());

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

        $this->fixtureBuilder->createCategoryRule('All store views rule', [
            'labelTypeId' => (int)$labelType->getId(),
            'categoryId' => (int)$category->getId(),
            'storeIds' => [0],
        ]);
        $this->fixtureBuilder->reindexAll();

        // See the comment in testResolvesFirstMatchingActiveRuleBySortOrder(): the product fixture above already
        // triggered and cached a "no label" resolution before the rule existed.
        $this->resolver->forgetProduct((int)$product->getId());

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

    #[\Magento\TestFramework\Fixture\Config('garan/warranty_label/disable_label_generator', '1', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\DataFixture(\Magento\Catalog\Test\Fixture\Product::class, as: 'product')]
    #[\Magento\TestFramework\Fixture\DbIsolation(false)]
    public function testGeneratedLabelIsHiddenWhenLabelGeneratorIsDisabled(): void
    {
        $product = $this->fixtures->get('product');

        $labelType = $this->fixtureBuilder->createLabelType('garan_generator_disabled', 'Generator Disabled Label');
        $this->fixtureBuilder->assignLabelToProduct($product, $labelType);

        $this->assertNull($this->resolver->resolve((int)$product->getId()));
        $this->assertNull($this->resolver->resolveForProduct($this->productRepository->get($product->getSku())));
    }

    #[\Magento\TestFramework\Fixture\Config('garan/warranty_label/disable_label_generator', '1', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\DataFixture(\Magento\Catalog\Test\Fixture\Product::class, as: 'product')]
    #[\Magento\TestFramework\Fixture\DbIsolation(false)]
    public function testLabelWithImageOverrideIsShownWhenLabelGeneratorIsDisabled(): void
    {
        $product = $this->fixtures->get('product');

        $labelType = $this->fixtureBuilder->createLabelType('garan_generator_disabled_override', 'Generator Disabled Override Label');
        $this->fixtureBuilder->assignLabelToProduct($product, $labelType);

        $product = $this->productRepository->get($product->getSku());
        $product->setData(
            \MageSuite\Garan\Setup\Patch\Data\AddWarrantyLabelOverrideAttributes::IMAGE_OVERRIDE_ATTRIBUTE_CODE,
            '/g/a/garan-generator-disabled-override.png'
        );
        $this->productRepository->save($product);

        $warrantyLabel = $this->resolver->resolve((int)$product->getId());

        $this->assertNotNull($warrantyLabel);
        $this->assertSame('garan_generator_disabled_override', $warrantyLabel->getCode());
        $this->assertStringContainsString(
            'garan/product_override/g/a/garan-generator-disabled-override.png',
            (string)$warrantyLabel->getImageUrl()
        );
    }
}
