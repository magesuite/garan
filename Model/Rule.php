<?php

declare(strict_types=1);

namespace MageSuite\Garan\Model;

class Rule extends \Magento\Rule\Model\AbstractModel implements \MageSuite\Garan\Api\Data\RuleInterface
{
    public const CACHE_TAG = 'magesuite_garan_rule';

    protected $_cacheTag = 'magesuite_garan_rule'; // phpcs:ignore
    protected $_eventPrefix = 'magesuite_garan_rule'; // phpcs:ignore

    public function __construct(
        \Magento\Framework\Model\Context $context,
        \Magento\Framework\Registry $registry,
        \Magento\Framework\Data\FormFactory $formFactory,
        \Magento\Framework\Stdlib\DateTime\TimezoneInterface $localeDate,
        protected \MageSuite\Garan\Model\Rule\Condition\CombineFactory $conditionsCombineFactory,
        protected \Magento\Rule\Model\Action\CollectionFactory $actionsFactory,
        ?\Magento\Framework\Model\ResourceModel\AbstractResource $resource = null,
        ?\Magento\Framework\Data\Collection\AbstractDb $resourceCollection = null,
        array $data = []
    ) {
        parent::__construct($context, $registry, $formFactory, $localeDate, $resource, $resourceCollection, $data);
    }

    protected function _construct(): void
    {
        $this->_init(\MageSuite\Garan\Model\ResourceModel\Rule::class);
    }

    public function getIdentities(): array
    {
        return [sprintf('%s_%s', self::CACHE_TAG, $this->getId())];
    }

    public function getConditionsFieldSetId(string $formName = ''): string
    {
        return $formName . 'rule_conditions_fieldset_' . $this->getId();
    }

    public function getConditionsInstance(): \Magento\Rule\Model\Condition\Combine
    {
        return $this->conditionsCombineFactory->create();
    }

    public function getActionsInstance(): \Magento\Rule\Model\Action\Collection
    {
        return $this->actionsFactory->create();
    }

    public function getName(): ?string
    {
        return $this->_getData('name');
    }

    public function setName(string $name): self
    {
        return $this->setData('name', $name);
    }

    public function getLabelTypeId(): ?int
    {
        $labelTypeId = $this->_getData('label_type_id');

        return $labelTypeId !== null ? (int)$labelTypeId : null;
    }

    public function setLabelTypeId(int $labelTypeId): self
    {
        return $this->setData('label_type_id', $labelTypeId);
    }

    public function getSortOrder(): int
    {
        return (int)$this->_getData('sort_order');
    }

    public function setSortOrder(int $sortOrder): self
    {
        return $this->setData('sort_order', $sortOrder);
    }

    public function isActive(): bool
    {
        return (bool)$this->_getData('is_active');
    }

    public function setIsActive(bool $isActive): self
    {
        return $this->setData('is_active', (int)$isActive);
    }

    public function getStoreIds(): array
    {
        if ($this->hasData('stores')) {
            return array_map('intval', (array)$this->getData('stores'));
        }

        return array_map('intval', (array)$this->_getData('store_id'));
    }

    public function setStoreIds(array $storeIds): self
    {
        return $this->setData('store_id', $storeIds);
    }
}
