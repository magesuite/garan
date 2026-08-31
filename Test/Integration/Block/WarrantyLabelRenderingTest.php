<?php

declare(strict_types=1);

namespace MageSuite\Garan\Test\Integration\Block;

#[\Magento\TestFramework\Fixture\AppArea('frontend')]
#[\Magento\TestFramework\Fixture\DbIsolation(true)]
class WarrantyLabelRenderingTest extends \PHPUnit\Framework\TestCase
{
    protected ?\Magento\Framework\View\LayoutInterface $layout = null;

    protected ?\Magento\Framework\Registry $registry = null;

    protected ?\Magento\Catalog\Api\ProductRepositoryInterface $productRepository = null;

    protected ?\MageSuite\Garan\Api\LabelTypeRepositoryInterface $labelTypeRepository = null;

    protected ?\MageSuite\Garan\Model\LabelTypeFactory $labelTypeFactory = null;

    protected ?\Magento\TestFramework\Fixture\DataFixtureStorage $fixtures = null;

    protected function setUp(): void
    {
        $objectManager = \Magento\TestFramework\Helper\Bootstrap::getObjectManager();

        $this->layout = $objectManager->get(\Magento\Framework\View\LayoutInterface::class);
        $this->registry = $objectManager->get(\Magento\Framework\Registry::class);
        $this->productRepository = $objectManager->get(\Magento\Catalog\Api\ProductRepositoryInterface::class);
        $this->labelTypeRepository = $objectManager->get(\MageSuite\Garan\Api\LabelTypeRepositoryInterface::class);
        $this->labelTypeFactory = $objectManager->get(\MageSuite\Garan\Model\LabelTypeFactory::class);
        $this->fixtures = $objectManager->get(\Magento\TestFramework\Fixture\DataFixtureStorageManager::class)->getStorage();
    }

    #[\Magento\TestFramework\Fixture\DataFixture(\Magento\Catalog\Test\Fixture\Product::class, as: 'product')]
    public function testProductPageBlockRendersResolvedWarrantyLabel(): void
    {
        $product = $this->fixtures->get('product');

        $labelType = $this->labelTypeFactory->create();
        $labelType->setCode('garan_pdp_render_test');
        $labelType->setCategory(\MageSuite\Garan\Api\Data\LabelTypeInterface::CATEGORY_STATUTORY);
        $labelType->setDurationMonths(24);
        $labelType->setIsActive(true);
        $labelType->setSortOrder(10);
        $labelType->setTitle('PDP Rendered Warranty Label');
        $labelType->setStoreIds([\Magento\Store\Model\Store::DEFAULT_STORE_ID]);
        $labelType = $this->labelTypeRepository->save($labelType);

        $product = $this->productRepository->get($product->getSku());
        $product->setData(\MageSuite\Garan\Setup\Patch\Data\AddWarrantyLabelAttribute::ATTRIBUTE_CODE, $labelType->getId());
        $this->productRepository->save($product);

        $this->registry->register('product', $product);

        $block = $this->layout->createBlock(
            \Magento\Framework\View\Element\Template::class,
            'garan.product.warranty-label.test'
        );
        $block->setTemplate('MageSuite_Garan::product/warranty-label.phtml');
        $block->setData('view_model', \Magento\TestFramework\Helper\Bootstrap::getObjectManager()->get(\MageSuite\Garan\ViewModel\WarrantyLabel::class));

        $html = $block->toHtml();

        $this->assertStringContainsString('PDP Rendered Warranty Label', $html);
    }
}
