<?php

declare(strict_types=1);

namespace MageSuite\Garan\Test\Integration\Controller\Adminhtml\LabelType;

#[\Magento\TestFramework\Fixture\DbIsolation(true)]
#[\Magento\TestFramework\Fixture\AppArea('adminhtml')]
class InlineEditTest extends \Magento\TestFramework\TestCase\AbstractBackendController
{
    protected ?\MageSuite\Garan\Model\LabelTypeFactory $labelTypeFactory = null;

    protected ?\MageSuite\Garan\Api\LabelTypeRepositoryInterface $labelTypeRepository = null;

    protected function setUp(): void
    {
        parent::setUp();

        $objectManager = \Magento\TestFramework\Helper\Bootstrap::getObjectManager();

        $this->labelTypeFactory = $objectManager->get(\MageSuite\Garan\Model\LabelTypeFactory::class);
        $this->labelTypeRepository = $objectManager->get(\MageSuite\Garan\Api\LabelTypeRepositoryInterface::class);
    }

    public function testInlineEditOfSortOrderPreservesLocalizedStoreContent(): void
    {
        $labelType = $this->labelTypeFactory->create();
        $labelType->setCode('garan_inline_edit_test');
        $labelType->setCategory(\MageSuite\Garan\Api\Data\LabelTypeInterface::CATEGORY_STATUTORY);
        $labelType->setDurationMonths(24);
        $labelType->setIsActive(true);
        $labelType->setSortOrder(10);
        $labelType->setTitle('Default Store Title');
        $labelType->setStoreIds([\Magento\Store\Model\Store::DEFAULT_STORE_ID]);
        $labelType->setStoreContent([
            ['store_id' => \Magento\Store\Model\Store::DEFAULT_STORE_ID, 'title' => 'Default Store Title', 'url' => null],
            ['store_id' => 1, 'title' => 'Localized Store Title', 'url' => 'https://example.com/localized'],
        ]);
        $saved = $this->labelTypeRepository->save($labelType);
        $labelTypeId = (int)$saved->getId();

        $this->getRequest()->setMethod(\Magento\Framework\App\Request\Http::METHOD_POST);
        $this->getRequest()->setPostValue([
            'items' => [
                $labelTypeId => ['sort_order' => '99'],
            ],
        ]);
        $this->dispatch('backend/garan/labeltype/inlineEdit');

        $reloaded = $this->labelTypeRepository->getById($labelTypeId);

        $this->assertSame(99, $reloaded->getSortOrder());

        $byStoreId = [];

        foreach ($reloaded->getStoreContent() as $row) {
            $byStoreId[(int)$row['store_id']] = $row;
        }

        $this->assertSame(
            'Localized Store Title',
            $byStoreId[1]['title'] ?? null,
            'Inline-editing sort_order must not overwrite the store-specific title.'
        );
        $this->assertSame(
            'https://example.com/localized',
            $byStoreId[1]['url'] ?? null,
            'Inline-editing sort_order must not overwrite the store-specific url.'
        );
        $this->assertSame('Default Store Title', $byStoreId[\Magento\Store\Model\Store::DEFAULT_STORE_ID]['title'] ?? null);
    }
}
