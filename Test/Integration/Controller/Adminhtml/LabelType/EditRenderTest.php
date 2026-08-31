<?php

declare(strict_types=1);

namespace MageSuite\Garan\Test\Integration\Controller\Adminhtml\LabelType;

#[\Magento\TestFramework\Fixture\DbIsolation(true)]
#[\Magento\TestFramework\Fixture\AppArea('adminhtml')]
class EditRenderTest extends \Magento\TestFramework\TestCase\AbstractBackendController
{
    public function testEditPageEmbedsEveryStoreContentRowForTheFormToDisplay(): void
    {
        $objectManager = \Magento\TestFramework\Helper\Bootstrap::getObjectManager();
        $labelTypeFactory = $objectManager->get(\MageSuite\Garan\Model\LabelTypeFactory::class);
        $repository = $objectManager->get(\MageSuite\Garan\Api\LabelTypeRepositoryInterface::class);

        $labelType = $labelTypeFactory->create();
        $labelType->setCode('garan_edit_render_test');
        $labelType->setCategory(\MageSuite\Garan\Api\Data\LabelTypeInterface::CATEGORY_STATUTORY);
        $labelType->setDurationMonths(24);
        $labelType->setIsActive(true);
        $labelType->setSortOrder(10);
        $labelType->setTitle('Edit Render Test Title');
        $labelType->setStoreIds([\Magento\Store\Model\Store::DEFAULT_STORE_ID]);
        $labelType->setStoreContent([
            ['store_id' => \Magento\Store\Model\Store::DEFAULT_STORE_ID, 'title' => 'Edit Render Test Title', 'url' => null],
            ['store_id' => 1, 'title' => 'Second Row Title', 'url' => 'https://example.com/x'],
        ]);
        $saved = $repository->save($labelType);

        $this->dispatch('backend/garan/labeltype/edit/label_type_id/' . $saved->getId());

        $body = (string) $this->getResponse()->getBody();

        $this->assertStringContainsString('"store_content":[', $body);
        $this->assertStringContainsString('"store_id":"0","title":"Edit Render Test Title","url":null', $body);
        $this->assertStringContainsString('"store_id":"1","title":"Second Row Title","url":"https:\/\/example.com\/x"', $body);
    }
}
