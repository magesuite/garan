<?php

declare(strict_types=1);

namespace MageSuite\Garan\Test\Integration\Controller\Adminhtml\Rule;

#[\Magento\TestFramework\Fixture\DbIsolation(true)]
#[\Magento\TestFramework\Fixture\AppArea('adminhtml')]
class SaveTest extends \Magento\TestFramework\TestCase\AbstractBackendController
{
    protected ?\MageSuite\Garan\Api\LabelTypeRepositoryInterface $labelTypeRepository = null;

    protected ?\MageSuite\Garan\Model\LabelTypeFactory $labelTypeFactory = null;

    protected ?\MageSuite\Garan\Model\ResourceModel\Rule\CollectionFactory $ruleCollectionFactory = null;

    protected function setUp(): void
    {
        parent::setUp();

        $objectManager = \Magento\TestFramework\Helper\Bootstrap::getObjectManager();

        $this->labelTypeRepository = $objectManager->get(\MageSuite\Garan\Api\LabelTypeRepositoryInterface::class);
        $this->labelTypeFactory = $objectManager->get(\MageSuite\Garan\Model\LabelTypeFactory::class);
        $this->ruleCollectionFactory = $objectManager->get(\MageSuite\Garan\Model\ResourceModel\Rule\CollectionFactory::class);
    }

    public function testSavingRuleFromAdminFormPersistsLabelTypeIdAndOtherFlatFields(): void
    {
        $labelTypeId = $this->createLabelType('garan_save_test_type');

        $this->getRequest()->setMethod(\Magento\Framework\App\Request\Http::METHOD_POST);
        $this->getRequest()->setPostValue([
            'rule_id' => '',
            'name' => 'Garan Save Test Rule',
            'label_type_id' => (string)$labelTypeId,
            'sort_order' => '15',
            'is_active' => '1',
            'store_id' => ['1'],
        ]);
        $this->dispatch('backend/garan/rule/save');

        $rule = $this->ruleCollectionFactory->create()
            ->addFieldToFilter('name', 'Garan Save Test Rule')
            ->getFirstItem();

        $this->assertNotEmpty($rule->getId());
        $this->assertSame($labelTypeId, $rule->getLabelTypeId());
        $this->assertSame(15, $rule->getSortOrder());
        $this->assertTrue($rule->isActive());
    }

    public function testSavingRuleFromAdminFormPersistsConditions(): void
    {
        $labelTypeId = $this->createLabelType('garan_save_test_conditions_type');

        $this->getRequest()->setMethod(\Magento\Framework\App\Request\Http::METHOD_POST);
        $this->getRequest()->setPostValue([
            'name' => 'Garan Save Test Rule With Conditions',
            'label_type_id' => (string)$labelTypeId,
            'sort_order' => '15',
            'is_active' => '1',
            'store_id' => ['1'],
            // The condition tree widget hardcodes its field name prefix to "rule"
            // regardless of the surrounding form's dataScope - this is the real shape
            // a browser submission takes.
            'rule' => [
                'conditions' => [
                    '1' => [
                        'type' => \MageSuite\Garan\Model\Rule\Condition\Combine::class,
                        'aggregator' => 'all',
                        'value' => '1',
                    ],
                    '1--1' => [
                        'type' => \MageSuite\Garan\Model\Rule\Condition\Product::class,
                        'attribute' => 'sku',
                        'operator' => '==',
                        'value' => 'GARAN-TEST-SKU',
                    ],
                ],
            ],
        ]);
        $this->dispatch('backend/garan/rule/save');

        $rule = $this->ruleCollectionFactory->create()
            ->addFieldToFilter('name', 'Garan Save Test Rule With Conditions')
            ->getFirstItem();

        $this->assertNotEmpty($rule->getId());

        $conditions = $rule->getConditions()->asArray();

        $this->assertNotEmpty($conditions['conditions'] ?? []);
        $this->assertSame('sku', $conditions['conditions'][0]['attribute'] ?? null);
        $this->assertSame('GARAN-TEST-SKU', $conditions['conditions'][0]['value'] ?? null);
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
}
