<?php

declare(strict_types=1);

namespace MageSuite\Garan\Model\LabelType;

class RequestDataMapper
{
    public function populate(array $data, \MageSuite\Garan\Api\Data\LabelTypeInterface $labelType): void
    {
        $labelType->setCode((string)$data['code']);
        $labelType->setCategory((string)$data['category']);
        $labelType->setDurationMonths($data['duration_months'] !== '' ? (int)$data['duration_months'] : null);
        $labelType->setIsActive((bool)($data['is_active'] ?? false));
        $labelType->setSortOrder((int)($data['sort_order'] ?? 0));
        $labelType->setImage($this->extractImageFileName($data['image'] ?? null));

        $storeContent = $this->extractStoreContent($data['store_content'] ?? []);
        $labelType->setStoreContent($storeContent);
        $labelType->setStoreIds(array_column($storeContent, 'store_id') ?: [0]);

        $defaultStoreContent = $this->pickDefaultStoreContent($storeContent);
        $labelType->setTitle((string)($defaultStoreContent['title'] ?? ''));
        $labelType->setUrl($defaultStoreContent['url'] ?? null);
    }

    protected function extractStoreContent(mixed $rows): array
    {
        if (!is_array($rows)) {
            return [];
        }

        $storeContent = [];

        foreach ($rows as $row) {
            if (!is_array($row) || !isset($row['store_id']) || $row['store_id'] === '') {
                continue;
            }

            $storeContent[] = [
                'store_id' => (int)$row['store_id'],
                'title' => (string)($row['title'] ?? ''),
                'url' => $this->extractUrl($row['url'] ?? null),
            ];
        }

        return $storeContent;
    }

    protected function pickDefaultStoreContent(array $storeContent): ?array
    {
        foreach ($storeContent as $row) {
            if ($row['store_id'] === \Magento\Store\Model\Store::DEFAULT_STORE_ID) {
                return $row;
            }
        }

        return $storeContent[0] ?? null;
    }

    protected function extractUrl(mixed $url): ?string
    {
        if (!is_string($url)) {
            return null;
        }

        $url = trim($url);

        return $url !== '' ? $url : null;
    }

    protected function extractImageFileName(mixed $image): ?string
    {
        if (is_array($image)) {
            return $image[0]['file'] ?? $image[0]['name'] ?? null;
        }

        return $image !== null && $image !== '' ? (string)$image : null;
    }
}
