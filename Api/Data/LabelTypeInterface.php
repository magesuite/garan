<?php

declare(strict_types=1);

namespace MageSuite\Garan\Api\Data;

/**
 * @api
 */
interface LabelTypeInterface
{
    public const CATEGORY_STATUTORY = 'statutory';
    public const CATEGORY_VOLUNTARY = 'voluntary';

    /**
     * @return int|null
     */
    public function getId(); // phpcs:ignore

    /**
     * @return string|null
     */
    public function getCode(): ?string;

    /**
     * @param string $code
     * @return $this
     */
    public function setCode(string $code): self;

    /**
     * @return string|null
     */
    public function getCategory(): ?string;

    /**
     * @param string $category
     * @return $this
     */
    public function setCategory(string $category): self;

    /**
     * @return int|null
     */
    public function getDurationMonths(): ?int;

    /**
     * @param int|null $durationMonths
     * @return $this
     */
    public function setDurationMonths(?int $durationMonths): self;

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
     * @return int
     */
    public function getSortOrder(): int;

    /**
     * @param int $sortOrder
     * @return $this
     */
    public function setSortOrder(int $sortOrder): self;

    /**
     * @return string|null
     */
    public function getTitle(): ?string;

    /**
     * @param string $title
     * @return $this
     */
    public function setTitle(string $title): self;

    /**
     * @return string|null
     */
    public function getImage(): ?string;

    /**
     * @param string|null $image
     * @return $this
     */
    public function setImage(?string $image): self;

    /**
     * @return string|null
     */
    public function getUrl(): ?string;

    /**
     * @param string|null $url
     * @return $this
     */
    public function setUrl(?string $url): self;

    /**
     * @return int[]
     */
    public function getStoreIds(): array;

    /**
     * @param int[] $storeIds
     * @return $this
     */
    public function setStoreIds(array $storeIds): self;

    /**
     * @return array<int, array{store_id: int, title: string, url: ?string}>
     */
    public function getStoreContent(): array;

    /**
     * @param array $storeContent
     * @return $this
     */
    public function setStoreContent(array $storeContent): self;
}
