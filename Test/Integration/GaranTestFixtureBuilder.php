<?php

declare(strict_types=1);

namespace MageSuite\Garan\Test\Integration;

/**
 * @SuppressWarnings(PHPMD.CouplingBetweenObjects)
 */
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
        protected \MageSuite\Garan\Model\ResourceModel\ProductLabelIndex $productLabelIndex,
        protected \MageSuite\Garan\Api\WarrantyLabelResolverInterface $warrantyLabelResolver
    ) {
    }

    public function createLabelType(
        string $code,
        string $title
    ): \MageSuite\Garan\Api\Data\LabelTypeInterface {
        $labelType = $this->labelTypeFactory->create();
        $labelType->setCode($code);
        $labelType->setDurationYears(2);
        $labelType->setIsActive(true);
        $labelType->setSortOrder(10);
        $labelType->setTitle($title);
        $labelType->setStoreIds([\Magento\Store\Model\Store::DEFAULT_STORE_ID]);

        $labelType = $this->labelTypeRepository->save($labelType);
        $labelTypeId = (int)$labelType->getId();
        $this->cleanup[] = fn () => $this->labelTypeRepository->deleteById($labelTypeId);

        return $labelType;
    }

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

    public function createProductRule(string $name, array $ruleData): \MageSuite\Garan\Api\Data\RuleInterface
    {
        $rule = $this->ruleFactory->create();
        $rule->setName($name);
        $rule->setLabelTypeId($ruleData['labelTypeId']);
        $rule->setSortOrder($ruleData['sortOrder'] ?? 10);
        $rule->setIsActive(true);
        $rule->setStoreIds($ruleData['storeIds'] ?? [0]);

        $rule->getConditions()->loadArray([
            'type' => \MageSuite\Garan\Model\Rule\Condition\Combine::class,
            'aggregator' => 'all',
            'value' => '1',
            'conditions' => [
                [
                    'type' => \MageSuite\Garan\Model\Rule\Condition\Product::class,
                    'attribute' => 'sku',
                    'operator' => '==',
                    'value' => (string)$ruleData['sku'],
                ],
            ],
        ]);

        return $this->saveRuleAndRegisterCleanup($rule);
    }

    public function assignLabelToProduct(
        \Magento\Catalog\Api\Data\ProductInterface $product,
        \MageSuite\Garan\Api\Data\LabelTypeInterface $labelType
    ): void {
        $this->createProductRule(
            sprintf('Assign %s to %s', $labelType->getCode(), $product->getSku()),
            ['labelTypeId' => (int)$labelType->getId(), 'sku' => $product->getSku()]
        );

        $productId = (int)$product->getId();
        $this->registerIndexCleanup($productId);
        $this->reindexList([$productId]);

        // A product load prior to this call (e.g. to read its SKU) may already have resolved and cached a
        // "no label" result for this product via the resolver's in-request memoization. Forget it so the
        // freshly created rule is actually picked up.
        $this->warrantyLabelResolver->forgetProduct($productId);
    }

    public function deactivateRule(\MageSuite\Garan\Api\Data\RuleInterface $rule): void
    {
        $rule->setIsActive(false);
        $this->ruleRepository->save($rule);
    }

    public function reindexAll(): void
    {
        $this->indexerRegistry->get(\MageSuite\Garan\Model\Indexer\ProductLabel::INDEXER_ID)->reindexAll();
    }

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
