<?php

declare(strict_types=1);

namespace MageSuite\Garan\Api\Data;

/**
 * @api
 */
interface WarrantyLabelInterface
{
    /**
     * @return string
     */
    public function getCode(): string;

    /**
     * @return string
     */
    public function getCategory(): string;

    /**
     * @return int|null
     */
    public function getDurationMonths(): ?int;

    /**
     * @return string
     */
    public function getTitle(): string;

    /**
     * @return string|null
     */
    public function getImageUrl(): ?string;

    /**
     * @return string|null
     */
    public function getUrl(): ?string;
}
