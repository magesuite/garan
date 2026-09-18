<?php

declare(strict_types=1);

namespace MageSuite\Garan\Test\Integration\Controller\Adminhtml\Product;

#[\Magento\TestFramework\Fixture\DbIsolation(true)]
#[\Magento\TestFramework\Fixture\AppArea('adminhtml')]
class EditRenderImageOverrideTest extends \Magento\TestFramework\TestCase\AbstractBackendController
{
    #[\Magento\TestFramework\Fixture\DataFixture(\Magento\Catalog\Test\Fixture\Product::class, as: 'product')]
    public function testEditPageRendersImageOverrideFieldAsImageUploader(): void
    {
        $product = $this->getProductFromFixture();

        $this->dispatch('backend/catalog/product/edit/id/' . $product->getId());

        $this->assertEquals(200, $this->getResponse()->getHttpResponseCode());

        $body = (string) $this->getResponse()->getBody();

        $this->assertStringContainsString('garan_image_override', $body);
        $this->assertStringContainsString('imageUploader', $body);
    }

    protected function getProductFromFixture(): \Magento\Catalog\Api\Data\ProductInterface
    {
        $objectManager = \Magento\TestFramework\Helper\Bootstrap::getObjectManager();
        $fixtures = $objectManager->get(\Magento\TestFramework\Fixture\DataFixtureStorageManager::class)->getStorage();

        return $fixtures->get('product');
    }
}
