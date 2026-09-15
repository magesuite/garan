<?php

declare(strict_types=1);

namespace MageSuite\Garan\Model;

class LabelType extends \Magento\Framework\Model\AbstractModel implements \MageSuite\Garan\Api\Data\LabelTypeInterface
{
    protected  $_eventPrefix = 'magesuite_garan_label_type'; // phpcs:ignore

    protected function _construct(): void
    {
        $this->_init(\MageSuite\Garan\Model\ResourceModel\LabelType::class);
    }

    public function getCode(): ?string
    {
        return $this->_getData('code');
    }

    public function setCode(string $code): self
    {
        return $this->setData('code', $code);
    }

    public function getDurationYears(): ?int
    {
        $durationYears = $this->_getData('duration_years');

        return $durationYears !== null ? (int)$durationYears : null;
    }

    public function setDurationYears(?int $durationYears): self
    {
        return $this->setData('duration_years', $durationYears);
    }

    public function isActive(): bool
    {
        return (bool)$this->_getData('is_active');
    }

    public function setIsActive(bool $isActive): self
    {
        return $this->setData('is_active', (int)$isActive);
    }

    public function getSortOrder(): int
    {
        return (int)$this->_getData('sort_order');
    }

    public function setSortOrder(int $sortOrder): self
    {
        return $this->setData('sort_order', $sortOrder);
    }

    public function getTitle(): ?string
    {
        return $this->_getData('title');
    }

    public function setTitle(string $title): self
    {
        return $this->setData('title', $title);
    }

    public function getUrl(): ?string
    {
        return $this->_getData('url');
    }

    public function setUrl(?string $url): self
    {
        return $this->setData('url', $url);
    }

    public function getStoreIds(): array
    {
        $storeIds = $this->_getData('store_id');

        return $storeIds !== null ? array_map('intval', (array)$storeIds) : [];
    }

    public function setStoreIds(array $storeIds): self
    {
        return $this->setData('store_id', $storeIds);
    }

    public function getStoreContent(): array
    {
        $storeContent = $this->_getData('store_content');

        return is_array($storeContent) ? $storeContent : [];
    }

    public function setStoreContent(array $storeContent): self
    {
        return $this->setData('store_content', $storeContent);
    }
}
