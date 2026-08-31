<?php

declare(strict_types=1);

namespace MageSuite\Garan\Test\Integration;

class GaranTestFixtureBuilder
{
    /** @var callable[] */
    protected array $cleanup = [];

    public function __construct(
        protected \MageSuite\Garan\Model\LabelTypeFactory $labelTypeFactory,
        protected \MageSuite\Garan\Api\LabelTypeRepositoryInterface $labelTypeRepository,
        protected \MageSuite\Garan\Model\RuleFactory $ruleFactory,
        protected \MageSuite\Garan\Api\RuleRepositoryInterface $ruleRepository,
        protected \Magento\Framework\Indexer\IndexerRegistry $indexerRegistry,
        protected \MageSuite\Garan\Model\ResourceModel\ProductLabelIndex $productLabelIndex
    ) {
    }

    public function createLabelType(string $code, string $title): \MageSuite\Garan\Api\Data\LabelTypeInterface
    {
        $labelType = $this->labelTypeFactory->create();
        $labelType->setCode($code);
        $labelType->setCategory(\MageSuite\Garan\Api\Data\LabelTypeInterface::CATEGORY_STATUTORY);
        $labelType->setDurationMonths(24);
        $labelType->setIsActive(true);
        $labelType->setSortOrder(10);
        $labelType->setTitle($title);
        $labelType->setStoreIds([\Magento\Store\Model\Store::DEFAULT_STORE_ID]);

        $labelType = $this->labelTypeRepository->save($labelType);
        $labelTypeId = (int)$labelType->getId();
        $this->cleanup[] = fn () => $this->labelTypeRepository->deleteById($labelTypeId);

        return $labelType;
    }

    /**
     * @param string $name
     * @param array{labelTypeId: int, categoryId: int, sortOrder?: int, storeIds?: int[]} $ruleData
     */
    public function createCategoryRule(string $name, array $ruleData): \MageSuite\Garan\Api\Data\RuleInterface
    {
        $rule = $this->ruleFactory->create();
        $rule->setName($name);
        $rule->setLabelTypeId($ruleData['labelTypeId']);
        $rule->setSortOrder($ruleData['sortOrder'] ?? 10);
        $rule->setIsActive(true);
        $rule->setStoreIds($ruleData['storeIds'] ?? [1]);

        $rule->getConditions()->loadArray([
            'type' => \MageSuite\Garan\Model\Rule\Condition\Combine::class,
            'aggregator' => 'all',
            'value' => '1',
            'conditions' => [
                [
                    'type' => \MageSuite\Garan\Model\Rule\Condition\Product::class,
                    'attribute' => 'category_ids',
                    'operator' => '()',
                    'value' => (string)$ruleData['categoryId'],
                ],
            ],
        ]);

        return $this->saveRuleAndRegisterCleanup($rule);
    }

    public function deactivateRule(\MageSuite\Garan\Api\Data\RuleInterface $rule): void
    {
        $rule->setIsActive(false);
        $this->ruleRepository->save($rule);
    }

    /**
     * Rules are matched against the catalog by the garan_product_label indexer, not live - run it
     * explicitly rather than relying on whatever indexer mode (save/schedule) happens to be set.
     */
    public function reindexAll(): void
    {
        $this->indexerRegistry->get(\MageSuite\Garan\Model\Indexer\ProductLabel::INDEXER_ID)->reindexAll();
    }

    /**
     * @param int[] $productIds
     */
    public function reindexList(array $productIds): void
    {
        $this->indexerRegistry->get(\MageSuite\Garan\Model\Indexer\ProductLabel::INDEXER_ID)->reindexList($productIds);
    }

    public function getLabelTypeIdFromIndex(int $productId, int $storeId): ?int
    {
        return $this->productLabelIndex->getLabelTypeId($productId, $storeId);
    }

    public function registerIndexCleanup(int $productId): void
    {
        $this->cleanup[] = fn () => $this->productLabelIndex->deleteByProductIds([$productId]);
    }

    /**
     * Rules/label types created directly (not via #[DataFixture]) and garan_product_label_index
     * rows (which have no FK to the product, by design - see db_schema.xml) aren't rolled back by
     * DbIsolation and need to be removed by hand.
     */
    public function rollback(): void
    {
        foreach (array_reverse($this->cleanup) as $callback) {
            $callback();
        }

        $this->cleanup = [];
    }

    protected function saveRuleAndRegisterCleanup(\MageSuite\Garan\Api\Data\RuleInterface $rule): \MageSuite\Garan\Api\Data\RuleInterface
    {
        $rule = $this->ruleRepository->save($rule);
        $ruleId = (int)$rule->getId();
        $this->cleanup[] = fn () => $this->ruleRepository->deleteById($ruleId);

        return $rule;
    }
}
