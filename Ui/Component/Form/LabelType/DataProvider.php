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
            $this->loadedData[$labelType->getId()] = $labelType->getData();
        }

        return $this->loadedData;
    }
}
