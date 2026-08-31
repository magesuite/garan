<?php

declare(strict_types=1);

namespace MageSuite\Garan\Test\Integration\Controller\Adminhtml\LabelType;

#[\Magento\TestFramework\Fixture\DbIsolation(true)]
#[\Magento\TestFramework\Fixture\AppArea('adminhtml')]
class SaveTest extends \Magento\TestFramework\TestCase\AbstractBackendController
{
    protected ?\MageSuite\Garan\Model\ResourceModel\LabelType\CollectionFactory $labelTypeCollectionFactory = null;

    protected ?\MageSuite\Garan\Model\LabelTypeFactory $labelTypeFactory = null;

    protected ?\MageSuite\Garan\Api\LabelTypeRepositoryInterface $labelTypeRepository = null;

    protected function setUp(): void
    {
        parent::setUp();

        $objectManager = \Magento\TestFramework\Helper\Bootstrap::getObjectManager();

        $this->labelTypeCollectionFactory = $objectManager->get(
            \MageSuite\Garan\Model\ResourceModel\LabelType\CollectionFactory::class
        );
        $this->labelTypeFactory = $objectManager->get(\MageSuite\Garan\Model\LabelTypeFactory::class);
        $this->labelTypeRepository = $objectManager->get(\MageSuite\Garan\Api\LabelTypeRepositoryInterface::class);
    }

    public function testSavingLabelTypeFromAdminFormPersistsStoreContentRows(): void
    {
        $this->getRequest()->setMethod(\Magento\Framework\App\Request\Http::METHOD_POST);
        $this->getRequest()->setPostValue([
            'label_type_id' => '',
            'code' => 'garan_save_test_store_content',
            'category' => \MageSuite\Garan\Api\Data\LabelTypeInterface::CATEGORY_STATUTORY,
            'duration_months' => '24',
            'is_active' => '1',
            'sort_order' => '10',
            // The dynamicRows field submits an array keyed by an internal record id, not sequential.
            'store_content' => [
                'record_1' => [
                    'store_id' => (string)\Magento\Store\Model\Store::DEFAULT_STORE_ID,
                    'title' => 'Default Store Title',
                    'url' => '',
                ],
                'record_2' => [
                    'store_id' => '1',
                    'title' => 'Main Website Store Title',
                    'url' => 'https://example.com/warranty',
                ],
            ],
        ]);
        $this->dispatch('backend/garan/labeltype/save');

        $labelType = $this->labelTypeCollectionFactory->create()
            ->addFieldToFilter('code', 'garan_save_test_store_content')
            ->getFirstItem();

        $this->assertNotEmpty($labelType->getId());

        $storeContent = $labelType->getStoreContent();

        $this->assertNotEmpty($storeContent, 'Store View Content should not be empty after save.');
        $this->assertCount(2, $storeContent);

        $byStoreId = [];

        foreach ($storeContent as $row) {
            $byStoreId[(int)$row['store_id']] = $row;
        }

        $this->assertSame('Default Store Title', $byStoreId[\Magento\Store\Model\Store::DEFAULT_STORE_ID]['title'] ?? null);
        $this->assertSame('Main Website Store Title', $byStoreId[1]['title'] ?? null);
        $this->assertSame('https://example.com/warranty', $byStoreId[1]['url'] ?? null);
    }

    public function testResavingAnExistingLabelTypeFromAdminFormKeepsStoreContentRows(): void
    {
        $labelType = $this->labelTypeFactory->create();
        $labelType->setCode('garan_resave_test_store_content');
        $labelType->setCategory(\MageSuite\Garan\Api\Data\LabelTypeInterface::CATEGORY_STATUTORY);
        $labelType->setDurationMonths(24);
        $labelType->setIsActive(true);
        $labelType->setSortOrder(10);
        $labelType->setStoreIds([\Magento\Store\Model\Store::DEFAULT_STORE_ID]);
        $labelType->setStoreContent([
            ['store_id' => \Magento\Store\Model\Store::DEFAULT_STORE_ID, 'title' => 'Original Default Title', 'url' => null],
            ['store_id' => 1, 'title' => 'Original Store 1 Title', 'url' => 'https://example.com/original'],
        ]);
        $saved = $this->labelTypeRepository->save($labelType);
        $labelTypeId = (int)$saved->getId();

        // Same shape the edit form resubmits when the admin reopens the record and hits Save again,
        // e.g. after only changing sort_order - the form still resends every existing row.
        $this->getRequest()->setMethod(\Magento\Framework\App\Request\Http::METHOD_POST);
        $this->getRequest()->setPostValue([
            'label_type_id' => (string)$labelTypeId,
            'code' => 'garan_resave_test_store_content',
            'category' => \MageSuite\Garan\Api\Data\LabelTypeInterface::CATEGORY_STATUTORY,
            'duration_months' => '24',
            'is_active' => '1',
            'sort_order' => '99',
            'store_content' => [
                'record_1' => [
                    'store_id' => (string)\Magento\Store\Model\Store::DEFAULT_STORE_ID,
                    'title' => 'Original Default Title',
                    'url' => '',
                ],
                'record_2' => [
                    'store_id' => '1',
                    'title' => 'Original Store 1 Title',
                    'url' => 'https://example.com/original',
                ],
            ],
        ]);
        $this->dispatch('backend/garan/labeltype/save');

        $reloaded = $this->labelTypeRepository->getById($labelTypeId);

        $this->assertSame(99, $reloaded->getSortOrder());

        $byStoreId = [];

        foreach ($reloaded->getStoreContent() as $row) {
            $byStoreId[(int)$row['store_id']] = $row;
        }

        $this->assertNotEmpty($byStoreId, 'Store View Content should not be empty after resaving an existing record.');
        $this->assertSame('Original Default Title', $byStoreId[\Magento\Store\Model\Store::DEFAULT_STORE_ID]['title'] ?? null);
        $this->assertSame('Original Store 1 Title', $byStoreId[1]['title'] ?? null);
        $this->assertSame('https://example.com/original', $byStoreId[1]['url'] ?? null);
    }
}
