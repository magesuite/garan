<?php

declare(strict_types=1);

namespace MageSuite\Garan\Test\Integration\Api;

#[\Magento\TestFramework\Fixture\DbIsolation(true)]
class LabelTypeRepositoryTest extends \PHPUnit\Framework\TestCase
{
    protected ?\MageSuite\Garan\Api\LabelTypeRepositoryInterface $labelTypeRepository = null;

    protected ?\MageSuite\Garan\Model\LabelTypeFactory $labelTypeFactory = null;

    protected function setUp(): void
    {
        $objectManager = \Magento\TestFramework\Helper\Bootstrap::getObjectManager();

        $this->labelTypeRepository = $objectManager->get(\MageSuite\Garan\Api\LabelTypeRepositoryInterface::class);
        $this->labelTypeFactory = $objectManager->get(\MageSuite\Garan\Model\LabelTypeFactory::class);
    }

    public function testSaveAndLoadRoundTrip(): void
    {
        $labelType = $this->createLabelType('garan_test_type', 'Test Warranty Label');

        $saved = $this->labelTypeRepository->save($labelType);
        $this->assertNotEmpty($saved->getId());

        $loaded = $this->labelTypeRepository->getById((int)$saved->getId());

        $this->assertSame('garan_test_type', $loaded->getCode());
        $this->assertSame(\MageSuite\Garan\Api\Data\LabelTypeInterface::CATEGORY_STATUTORY, $loaded->getCategory());
        $this->assertSame(24, $loaded->getDurationMonths());
        $this->assertTrue($loaded->isActive());
        $this->assertSame('Test Warranty Label', $loaded->getTitle());
    }

    public function testGetByCodeFindsSavedLabelType(): void
    {
        $labelType = $this->createLabelType('garan_test_by_code', 'Findable By Code');
        $this->labelTypeRepository->save($labelType);

        $found = $this->labelTypeRepository->getByCode('garan_test_by_code');

        $this->assertSame('garan_test_by_code', $found->getCode());
    }

    public function testGetByCodeThrowsWhenMissing(): void
    {
        $this->expectException(\Magento\Framework\Exception\NoSuchEntityException::class);

        $this->labelTypeRepository->getByCode('garan_does_not_exist');
    }

    public function testDeleteByIdRemovesLabelType(): void
    {
        $labelType = $this->createLabelType('garan_test_delete', 'To Be Deleted');
        $saved = $this->labelTypeRepository->save($labelType);
        $labelTypeId = (int)$saved->getId();

        $this->assertTrue($this->labelTypeRepository->deleteById($labelTypeId));

        $this->expectException(\Magento\Framework\Exception\NoSuchEntityException::class);
        $this->labelTypeRepository->getById($labelTypeId);
    }

    public function testUpdatingTitleAfterLoadPersistsWithoutTouchingStoreContent(): void
    {
        $labelType = $this->createLabelType('garan_test_title_update', 'Original Title');
        $saved = $this->labelTypeRepository->save($labelType);
        $labelTypeId = (int)$saved->getId();

        $loaded = $this->labelTypeRepository->getById($labelTypeId);
        $loaded->setTitle('Updated Title');
        $this->labelTypeRepository->save($loaded);

        $reloaded = $this->labelTypeRepository->getById($labelTypeId);

        $this->assertSame('Updated Title', $reloaded->getTitle());
    }

    public function testStoreScopedTitleFallsBackToDefaultStore(): void
    {
        $labelType = $this->createLabelType('garan_test_store_scope', 'Default Store Title');
        $saved = $this->labelTypeRepository->save($labelType);

        $labelTypeResource = \Magento\TestFramework\Helper\Bootstrap::getObjectManager()
            ->get(\MageSuite\Garan\Model\ResourceModel\LabelType::class);

        $content = $labelTypeResource->getContentForStore((int)$saved->getId(), 999);

        $this->assertSame('Default Store Title', $content['title']);
    }

    protected function createLabelType(string $code, string $title): \MageSuite\Garan\Api\Data\LabelTypeInterface
    {
        $labelType = $this->labelTypeFactory->create();
        $labelType->setCode($code);
        $labelType->setCategory(\MageSuite\Garan\Api\Data\LabelTypeInterface::CATEGORY_STATUTORY);
        $labelType->setDurationMonths(24);
        $labelType->setIsActive(true);
        $labelType->setSortOrder(10);
        $labelType->setTitle($title);
        $labelType->setImage(null);
        $labelType->setStoreIds([\Magento\Store\Model\Store::DEFAULT_STORE_ID]);

        return $labelType;
    }
}
