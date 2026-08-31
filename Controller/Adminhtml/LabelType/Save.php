<?php

declare(strict_types=1);

namespace MageSuite\Garan\Controller\Adminhtml\LabelType;

class Save extends \Magento\Backend\App\Action
{
    public const ADMIN_RESOURCE = 'MageSuite_Garan::label_type';

    public function __construct(
        \Magento\Backend\App\Action\Context $context,
        protected \MageSuite\Garan\Model\LabelTypeFactory $labelTypeFactory,
        protected \MageSuite\Garan\Api\LabelTypeRepositoryInterface $labelTypeRepository
    ) {
        parent::__construct($context);
    }

    public function execute(): \Magento\Framework\Controller\ResultInterface
    {
        $resultRedirect = $this->resultRedirectFactory->create();
        $data = $this->getRequest()->getPostValue();

        try {
            $labelType = $this->loadLabelType((int)($data['label_type_id'] ?? 0));
            $this->populateLabelType($labelType, $data);
            $this->labelTypeRepository->save($labelType);

            $this->messageManager->addSuccessMessage(__('Warranty label type was saved.'));

            return $resultRedirect->setPath('*/*/edit', ['label_type_id' => $labelType->getId()]);
        } catch (\Exception $exception) {
            $this->messageManager->addErrorMessage(
                __('There was an error while saving the label type: %1', $exception->getMessage())
            );

            return $resultRedirect->setPath('*/*/new');
        }
    }

    protected function loadLabelType(int $labelTypeId): \MageSuite\Garan\Api\Data\LabelTypeInterface
    {
        if (!$labelTypeId) {
            return $this->labelTypeFactory->create();
        }

        return $this->labelTypeRepository->getById($labelTypeId);
    }

    protected function populateLabelType(\MageSuite\Garan\Api\Data\LabelTypeInterface $labelType, array $data): void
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

    /**
     * The store_content dynamicRows field submits an array (keyed by an internal record id, not
     * sequential) of ['store_id' => string, 'title' => string, 'url' => string] rows - one per store
     * view row the administrator added, each carrying its own title/url distinct from the others.
     *
     * @return array<int, array{store_id: int, title: string, url: ?string}>
     */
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

    /**
     * Each row is a store_id/title/url triple: array<int, array{store_id: int, title: string, url: ?string}>.
     *
     * @param array $storeContent
     */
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

    /**
     * The fileUploader form element submits an array of file info for the current file (or an
     * empty array once removed), not a plain filename. A freshly uploaded file carries both the
     * slugified server filename in "file" and the raw client filename in "name" - "file" is the
     * one actually saved to disk and must be preferred; "name" only applies as a fallback when
     * re-submitting an existing image untouched, where ImageUploader response shape isn't present.
     */
    protected function extractImageFileName(mixed $image): ?string
    {
        if (is_array($image)) {
            return $image[0]['file'] ?? $image[0]['name'] ?? null;
        }

        return $image !== null && $image !== '' ? (string)$image : null;
    }
}
