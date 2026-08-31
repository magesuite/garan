<?php

declare(strict_types=1);

namespace MageSuite\Garan\Api;

/**
 * @api
 */
interface LabelTypeRepositoryInterface
{
    /**
     * @param int $labelTypeId
     * @return \MageSuite\Garan\Api\Data\LabelTypeInterface
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     */
    public function getById(int $labelTypeId): \MageSuite\Garan\Api\Data\LabelTypeInterface;

    /**
     * @param string $code
     * @return \MageSuite\Garan\Api\Data\LabelTypeInterface
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     */
    public function getByCode(string $code): \MageSuite\Garan\Api\Data\LabelTypeInterface;

    /**
     * @param \Magento\Framework\Api\SearchCriteriaInterface $searchCriteria
     * @return \Magento\Framework\Api\SearchResultsInterface
     */
    public function getList(\Magento\Framework\Api\SearchCriteriaInterface $searchCriteria): \Magento\Framework\Api\SearchResultsInterface;

    /**
     * @param \MageSuite\Garan\Api\Data\LabelTypeInterface $labelType
     * @return \MageSuite\Garan\Api\Data\LabelTypeInterface
     * @throws \Magento\Framework\Exception\CouldNotSaveException
     */
    public function save(\MageSuite\Garan\Api\Data\LabelTypeInterface $labelType): \MageSuite\Garan\Api\Data\LabelTypeInterface;

    /**
     * @param int $labelTypeId
     * @return bool
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     * @throws \Magento\Framework\Exception\CouldNotDeleteException
     */
    public function deleteById(int $labelTypeId): bool;
}
