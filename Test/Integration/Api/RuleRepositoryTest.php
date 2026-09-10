<?php

declare(strict_types=1);

namespace MageSuite\Garan\Test\Integration\Api;

#[\Magento\TestFramework\Fixture\DbIsolation(true)]
class RuleRepositoryTest extends \PHPUnit\Framework\TestCase
{
    protected ?\MageSuite\Garan\Api\RuleRepositoryInterface $ruleRepository = null;

    protected ?\MageSuite\Garan\Api\LabelTypeRepositoryInterface $labelTypeRepository = null;

    protected ?\MageSuite\Garan\Model\RuleFactory $ruleFactory = null;

    protected ?\MageSuite\Garan\Model\LabelTypeFactory $labelTypeFactory = null;

    protected function setUp(): void
    {
        $objectManager = \Magento\TestFramework\Helper\Bootstrap::getObjectManager();

        $this->ruleRepository = $objectManager->get(\MageSuite\Garan\Api\RuleRepositoryInterface::class);
        $this->labelTypeRepository = $objectManager->get(\MageSuite\Garan\Api\LabelTypeRepositoryInterface::class);
        $this->ruleFactory = $objectManager->get(\MageSuite\Garan\Model\RuleFactory::class);
        $this->labelTypeFactory = $objectManager->get(\MageSuite\Garan\Model\LabelTypeFactory::class);
    }

    public function testSaveAndLoadRoundTrip(): void
    {
        $labelTypeId = $this->createLabelType('garan_rule_test_type');
        $rule = $this->createRule('Garan Test Rule', $labelTypeId);

        $saved = $this->ruleRepository->save($rule);
        $this->assertNotEmpty($saved->getId());

        $loaded = $this->ruleRepository->getById((int)$saved->getId());

        $this->assertSame('Garan Test Rule', $loaded->getName());
        $this->assertSame($labelTypeId, $loaded->getLabelTypeId());
        $this->assertTrue($loaded->isActive());
        $this->assertSame([1], $loaded->getStoreIds());
    }

    public function testClearingStoreIdsRemovesPreviousAssignments(): void
    {
        $labelTypeId = $this->createLabelType('garan_rule_test_clear_stores_type');
        $rule = $this->createRule('Garan Test Rule With Cleared Stores', $labelTypeId);
        $saved = $this->ruleRepository->save($rule);

        $saved->setStoreIds([]);
        $this->ruleRepository->save($saved);

        $loaded = $this->ruleRepository->getById((int)$saved->getId());

        $this->assertSame([], $loaded->getStoreIds());
    }

    public function testDeleteByIdRemovesRule(): void
    {
        $labelTypeId = $this->createLabelType('garan_rule_test_delete_type');
        $rule = $this->createRule('To Be Deleted', $labelTypeId);
        $saved = $this->ruleRepository->save($rule);
        $ruleId = (int)$saved->getId();

        $this->assertTrue($this->ruleRepository->deleteById($ruleId));

        $this->expectException(\Magento\Framework\Exception\NoSuchEntityException::class);
        $this->ruleRepository->getById($ruleId);
    }

    public function testGetByIdThrowsForMissingRule(): void
    {
        $this->expectException(\Magento\Framework\Exception\NoSuchEntityException::class);

        $this->ruleRepository->getById(999999);
    }

    protected function createLabelType(string $code): int
    {
        $labelType = $this->labelTypeFactory->create();
        $labelType->setCode($code);
        $labelType->setCategory(\MageSuite\Garan\Api\Data\LabelTypeInterface::CATEGORY_STATUTORY);
        $labelType->setDurationMonths(24);
        $labelType->setIsActive(true);
        $labelType->setSortOrder(10);
        $labelType->setTitle('Test Label Type');
        $labelType->setStoreIds([\Magento\Store\Model\Store::DEFAULT_STORE_ID]);

        $saved = $this->labelTypeRepository->save($labelType);

        return (int)$saved->getId();
    }

    protected function createRule(string $name, int $labelTypeId): \MageSuite\Garan\Api\Data\RuleInterface
    {
        $rule = $this->ruleFactory->create();
        $rule->setName($name);
        $rule->setLabelTypeId($labelTypeId);
        $rule->setSortOrder(10);
        $rule->setIsActive(true);
        $rule->setStoreIds([1]);

        return $rule;
    }
}
