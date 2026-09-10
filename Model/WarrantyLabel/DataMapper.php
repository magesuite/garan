<?php

declare(strict_types=1);

namespace MageSuite\Garan\Model\WarrantyLabel;

class DataMapper
{
    public function toArray(\MageSuite\Garan\Api\Data\WarrantyLabelInterface $warrantyLabel): array
    {
        return [
            'code' => $warrantyLabel->getCode(),
            'category' => $warrantyLabel->getCategory(),
            'durationMonths' => $warrantyLabel->getDurationMonths(),
            'title' => $warrantyLabel->getTitle(),
            'imageUrl' => $warrantyLabel->getImageUrl(),
            'url' => $warrantyLabel->getUrl(),
        ];
    }
}
