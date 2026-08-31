<?php

declare(strict_types=1);

namespace MageSuite\Garan\Ui\Component\Form\LabelType;

class DataProvider extends \Magento\Ui\DataProvider\AbstractDataProvider
{
    protected ?array $loadedData = null;

    public function __construct(
        string $name,
        string $primaryFieldName,
        string $requestFieldName,
        \MageSuite\Garan\Model\ResourceModel\LabelType\CollectionFactory $collectionFactory,
        protected \Magento\Framework\UrlInterface $urlBuilder,
        array $meta = [],
        array $data = []
    ) {
        $this->collection = $collectionFactory->create();

        parent::__construct($name, $primaryFieldName, $requestFieldName, $meta, $data);
    }

    public function getData(): array
    {
        if ($this->loadedData !== null) {
            return $this->loadedData;
        }

        $this->loadedData = [];

        foreach ($this->collection->getItems() as $labelType) {
            $itemData = $labelType->getData();
            $itemData['image'] = $this->buildImageFieldValue($labelType->getImage());

            $this->loadedData[$labelType->getId()] = $itemData;
        }

        return $this->loadedData;
    }

    /**
     * The fileUploader form element renders its currently-saved file from an array of file info,
     * not the plain filename garan_label_type_store stores it as.
     */
    protected function buildImageFieldValue(?string $image): array
    {
        if (!$image) {
            return [];
        }

        return [
            [
                'name' => $image,
                'url' => $this->urlBuilder->getBaseUrl(['_type' => \Magento\Framework\UrlInterface::URL_TYPE_MEDIA])
                    . \MageSuite\Garan\Model\WarrantyLabelResolver::IMAGE_MEDIA_PATH . $image,
            ],
        ];
    }
}
