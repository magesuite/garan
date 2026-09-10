<?php

declare(strict_types=1);

namespace MageSuite\Garan\Model;

class WarrantyLabel implements \MageSuite\Garan\Api\Data\WarrantyLabelInterface
{
    public function __construct(
        protected string $code,
        protected string $category,
        protected ?int $durationMonths,
        protected string $title,
        protected ?string $imageUrl,
        protected ?string $url = null
    ) {
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function getCategory(): string
    {
        return $this->category;
    }

    public function getDurationMonths(): ?int
    {
        return $this->durationMonths;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getImageUrl(): ?string
    {
        return $this->imageUrl;
    }

    public function getUrl(): ?string
    {
        return $this->url;
    }
}
