<?php

declare(strict_types=1);

namespace MageSuite\Garan\Model;

class RuleRepository implements \MageSuite\Garan\Api\RuleRepositoryInterface
{
    public function __construct(
        protected \MageSuite\Garan\Model\RuleFactory $ruleFactory,
        protected \MageSuite\Garan\Model\ResourceModel\Rule $resource,
        protected \MageSuite\Garan\Model\ResourceModel\Rule\CollectionFactory $collectionFactory,
        protected \Magento\Framework\Api\SearchResultsInterfaceFactory $searchResultsFactory,
        protected \Magento\Framework\Api\SearchCriteria\CollectionProcessorInterface $collectionProcessor
    ) {
    }

    public function getById(int $ruleId): \MageSuite\Garan\Api\Data\RuleInterface
    {
        $rule = $this->ruleFactory->create();
        $this->resource->load($rule, $ruleId);

        if (!$rule->getId()) {
            throw new \Magento\Framework\Exception\NoSuchEntityException(
                __('Rule with id "%1" does not exist.', $ruleId)
            );
        }

        return $rule;
    }

    public function getList(\Magento\Framework\Api\SearchCriteriaInterface $searchCriteria): \Magento\Framework\Api\SearchResultsInterface
    {
        $collection = $this->collectionFactory->create();

        $this->collectionProcessor->process($searchCriteria, $collection);

        $searchResults = $this->searchResultsFactory->create();
        $searchResults->setSearchCriteria($searchCriteria);
        $searchResults->setItems($collection->getItems());
        $searchResults->setTotalCount($collection->getSize());

        return $searchResults;
    }

    public function save(\MageSuite\Garan\Api\Data\RuleInterface $rule): \MageSuite\Garan\Api\Data\RuleInterface
    {
        try {
            $this->resource->save($rule);
        } catch (\Exception $e) {
            throw new \Magento\Framework\Exception\CouldNotSaveException(
                __('Could not save rule: %1', $e->getMessage()),
                $e
            );
        }

        return $rule;
    }

    public function deleteById(int $ruleId): bool
    {
        $rule = $this->getById($ruleId);

        try {
            $this->resource->delete($rule);
        } catch (\Exception $e) {
            throw new \Magento\Framework\Exception\CouldNotDeleteException(
                __('Could not delete rule: %1', $e->getMessage()),
                $e
            );
        }

        return true;
    }
}
