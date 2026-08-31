<?php

declare(strict_types=1);

namespace MageSuite\Garan\Model;

class LabelTypeRepository implements \MageSuite\Garan\Api\LabelTypeRepositoryInterface
{
    public function __construct(
        protected \MageSuite\Garan\Model\LabelTypeFactory $labelTypeFactory,
        protected \MageSuite\Garan\Model\ResourceModel\LabelType $resource,
        protected \MageSuite\Garan\Model\ResourceModel\LabelType\CollectionFactory $collectionFactory,
        protected \Magento\Framework\Api\SearchResultsInterfaceFactory $searchResultsFactory,
        protected \Magento\Framework\Api\SearchCriteria\CollectionProcessorInterface $collectionProcessor
    ) {
    }

    public function getById(int $labelTypeId): \MageSuite\Garan\Api\Data\LabelTypeInterface
    {
        $labelType = $this->labelTypeFactory->create();
        $this->resource->load($labelType, $labelTypeId);

        if (!$labelType->getId()) {
            throw new \Magento\Framework\Exception\NoSuchEntityException(
                __('Label type with id "%1" does not exist.', $labelTypeId)
            );
        }

        return $labelType;
    }

    public function getByCode(string $code): \MageSuite\Garan\Api\Data\LabelTypeInterface
    {
        $collection = $this->collectionFactory->create();
        $collection->addFieldToFilter('code', $code);
        $collection->setPageSize(1);

        $labelType = $collection->getFirstItem();

        if (!$labelType->getId()) {
            throw new \Magento\Framework\Exception\NoSuchEntityException(
                __('Label type with code "%1" does not exist.', $code)
            );
        }

        return $labelType;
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

    public function save(\MageSuite\Garan\Api\Data\LabelTypeInterface $labelType): \MageSuite\Garan\Api\Data\LabelTypeInterface
    {
        try {
            $this->resource->save($labelType);
        } catch (\Exception $e) {
            throw new \Magento\Framework\Exception\CouldNotSaveException(
                __('Could not save label type: %1', $e->getMessage()),
                $e
            );
        }

        return $labelType;
    }

    public function deleteById(int $labelTypeId): bool
    {
        $labelType = $this->getById($labelTypeId);

        try {
            $this->resource->delete($labelType);
        } catch (\Exception $e) {
            throw new \Magento\Framework\Exception\CouldNotDeleteException(
                __('Could not delete label type: %1', $e->getMessage()),
                $e
            );
        }

        return true;
    }
}
