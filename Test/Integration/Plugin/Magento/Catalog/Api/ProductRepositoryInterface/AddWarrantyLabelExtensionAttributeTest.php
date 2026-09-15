<?php

declare(strict_types=1);

namespace MageSuite\Garan\Test\Integration\Plugin\Magento\Catalog\Api\ProductRepositoryInterface;

#[\Magento\TestFramework\Fixture\DbIsolation(true)]
class AddWarrantyLabelExtensionAttributeTest extends \PHPUnit\Framework\TestCase
{
    protected ?\MageSuite\Garan\Test\Integration\GaranTestFixtureBuilder $fixtureBuilder = null;

    protected ?\Magento\Catalog\Api\ProductRepositoryInterface $productRepository = null;

    protected function setUp(): void
    {
        $objectManager = \Magento\TestFramework\Helper\Bootstrap::getObjectManager();

        $this->fixtureBuilder = $objectManager->get(\MageSuite\Garan\Test\Integration\GaranTestFixtureBuilder::class);
        $this->productRepository = $objectManager->get(\Magento\Catalog\Api\ProductRepositoryInterface::class);
    }

    protected function tearDown(): void
    {
        $this->fixtureBuilder->rollback();
    }

    #[\Magento\TestFramework\Fixture\DataFixture(\Magento\Catalog\Test\Fixture\Product::class, as: 'product')]
    #[\Magento\TestFramework\Fixture\Config('garan/general/is_enabled', '1', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\DbIsolation(false)]
    public function testGetByIdPopulatesTheWarrantyLabelExtensionAttribute(): void
    {
        $product = $this->getProductFromFixture();

        $labelType = $this->fixtureBuilder->createLabelType('garan_product_ext_attr_test', 'Extension Attribute Warranty Label');
        $this->fixtureBuilder->assignLabelToProduct($product, $labelType);

        $loaded = $this->productRepository->getById((int)$product->getId(), false, null, true);
        $extensionAttributes = $loaded->getExtensionAttributes();

        $this->assertNotNull($extensionAttributes);

        $warrantyLabel = $extensionAttributes->getWarrantyLabel();

        $this->assertNotNull($warrantyLabel);
        $this->assertSame('garan_product_ext_attr_test', $warrantyLabel->getCode());
        $this->assertSame('Extension Attribute Warranty Label', $warrantyLabel->getTitle());
    }

    #[\Magento\TestFramework\Fixture\DataFixture(\Magento\Catalog\Test\Fixture\Product::class, as: 'product')]
    public function testGetByIdLeavesTheExtensionAttributeUnsetWhenProductHasNoLabel(): void
    {
        $product = $this->getProductFromFixture();

        $loaded = $this->productRepository->getById((int)$product->getId());
        $extensionAttributes = $loaded->getExtensionAttributes();

        $warrantyLabel = $extensionAttributes !== null ? $extensionAttributes->getWarrantyLabel() : null;

        $this->assertNull($warrantyLabel);
    }

    protected function getProductFromFixture(): \Magento\Catalog\Api\Data\ProductInterface
    {
        $objectManager = \Magento\TestFramework\Helper\Bootstrap::getObjectManager();
        $fixtures = $objectManager->get(\Magento\TestFramework\Fixture\DataFixtureStorageManager::class)->getStorage();

        return $fixtures->get('product');
    }
}
