<?php

declare(strict_types=1);

namespace MageSuite\Garan\Model\WarrantyLabel;

class OrderItemSnapshot
{
    public const string DATA_KEY = 'garan_warranty_label';

    public function __construct(
        protected \MageSuite\Garan\Model\WarrantyLabel\DataMapper $dataMapper,
        protected \MageSuite\Garan\Api\Data\WarrantyLabelInterfaceFactory $warrantyLabelFactory,
        protected \Magento\Framework\Serialize\Serializer\Json $json,
        protected \MageSuite\Garan\Model\WarrantyLabel\GeneratedLabelFilter $generatedLabelFilter
    ) {
    }

    public function build(\MageSuite\Garan\Api\Data\WarrantyLabelInterface $warrantyLabel): string
    {
        return $this->json->serialize($this->dataMapper->toArray($warrantyLabel));
    }

    public function read(\Magento\Sales\Model\Order\Item $orderItem): ?\MageSuite\Garan\Api\Data\WarrantyLabelInterface
    {
        $serialized = $orderItem->getData(self::DATA_KEY);

        if (!$serialized) {
            return null;
        }

        $data = $this->unserialize($serialized);

        if (!is_array($data)) {
            return null;
        }

        return $this->generatedLabelFilter->filter(
            $this->warrantyLabelFactory->create($data),
            (int)$orderItem->getStoreId()
        );
    }

    protected function unserialize(string $serialized): mixed
    {
        try {
            return $this->json->unserialize($serialized);
        } catch (\InvalidArgumentException $exception) {
            return null;
        }
    }
}
