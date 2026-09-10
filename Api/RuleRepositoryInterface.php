<?php

declare(strict_types=1);

namespace MageSuite\Garan\Api;

/**
 * @api
 */
interface RuleRepositoryInterface
{
    /**
     * @param int $ruleId
     * @return \MageSuite\Garan\Api\Data\RuleInterface
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     */
    public function getById(int $ruleId): \MageSuite\Garan\Api\Data\RuleInterface;

    /**
     * @param \Magento\Framework\Api\SearchCriteriaInterface $searchCriteria
     * @return \Magento\Framework\Api\SearchResultsInterface
     */
    public function getList(\Magento\Framework\Api\SearchCriteriaInterface $searchCriteria): \Magento\Framework\Api\SearchResultsInterface;

    /**
     * @param \MageSuite\Garan\Api\Data\RuleInterface $rule
     * @return \MageSuite\Garan\Api\Data\RuleInterface
     * @throws \Magento\Framework\Exception\CouldNotSaveException
     */
    public function save(\MageSuite\Garan\Api\Data\RuleInterface $rule): \MageSuite\Garan\Api\Data\RuleInterface;

    /**
     * @param int $ruleId
     * @return bool
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     * @throws \Magento\Framework\Exception\CouldNotDeleteException
     */
    public function deleteById(int $ruleId): bool;
}
