<?php

declare(strict_types=1);

namespace MageSuite\Garan\Test\Integration\Controller\Adminhtml\Product;

#[\Magento\TestFramework\Fixture\AppArea('adminhtml')]
class SaveClearsImageOverrideWhenOmittedTest extends \Magento\TestFramework\TestCase\AbstractBackendController
{
    #[\Magento\TestFramework\Fixture\DataFixture(\Magento\Catalog\Test\Fixture\Product::class, as: 'product')]
    #[\Magento\TestFramework\Fixture\DbIsolation(false)]
    public function testSavingTheFormWithoutTheImageOverrideKeyClearsAPreviouslySetValue(): void
    {
        $objectManager = \Magento\TestFramework\Helper\Bootstrap::getObjectManager();
        $fixtures = $objectManager->get(\Magento\TestFramework\Fixture\DataFixtureStorageManager::class)->getStorage();
        $product = $fixtures->get('product');

        $productRepository = $objectManager->get(\Magento\Catalog\Api\ProductRepositoryInterface::class);
        $product = $productRepository->get($product->getSku());
        $product->setData(
            \MageSuite\Garan\Setup\Patch\Data\AddWarrantyLabelOverrideAttributes::IMAGE_OVERRIDE_ATTRIBUTE_CODE,
            'garan-image-override.png'
        );
        $productRepository->save($product);

        $reloaded = $productRepository->get($product->getSku(), false, null, true);
        $this->assertSame(
            'garan-image-override.png',
            $reloaded->getData(\MageSuite\Garan\Setup\Patch\Data\AddWarrantyLabelOverrideAttributes::IMAGE_OVERRIDE_ATTRIBUTE_CODE),
            'Fixture setup did not persist the initial override value.'
        );

        $this->getRequest()->setMethod(\Magento\Framework\App\Request\Http::METHOD_POST);
        $this->getRequest()->setPostValue([
            'product' => [
                'name' => $product->getName(),
            ],
        ]);
        $this->dispatch(
            'backend/catalog/product/save/id/' . $product->getId() . '/type/simple/store/0/back/edit'
        );

        $productRepository = $objectManager->create(\Magento\Catalog\Api\ProductRepositoryInterface::class);
        $saved = $productRepository->get($product->getSku(), false, null, true);

        $this->assertEmpty(
            $saved->getData(\MageSuite\Garan\Setup\Patch\Data\AddWarrantyLabelOverrideAttributes::IMAGE_OVERRIDE_ATTRIBUTE_CODE),
            'The image override was not cleared when omitted from the posted product data.'
        );
    }
}
