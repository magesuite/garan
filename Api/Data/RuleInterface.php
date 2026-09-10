<?php

declare(strict_types=1);

namespace MageSuite\Garan\Api\Data;

/**
 * @api
 */
interface RuleInterface
{
    /**
     * @return int|null
     */
    public function getId(); // phpcs:ignore

    /**
     * @return string|null
     */
    public function getName(): ?string;

    /**
     * @param string $name
     * @return $this
     */
    public function setName(string $name): self;

    /**
     * @return int|null
     */
    public function getLabelTypeId(): ?int;

    /**
     * @param int $labelTypeId
     * @return $this
     */
    public function setLabelTypeId(int $labelTypeId): self;

    /**
     * @return int
     */
    public function getSortOrder(): int;

    /**
     * @param int $sortOrder
     * @return $this
     */
    public function setSortOrder(int $sortOrder): self;

    /**
     * @return bool
     */
    public function isActive(): bool;

    /**
     * @param bool $isActive
     * @return $this
     */
    public function setIsActive(bool $isActive): self;

    /**
     * @return int[]
     */
    public function getStoreIds(): array;

    /**
     * @param int[] $storeIds
     * @return $this
     */
    public function setStoreIds(array $storeIds): self;
}
