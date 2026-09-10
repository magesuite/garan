<?php

declare(strict_types=1);

namespace MageSuite\Garan\Model\WarrantyLabel;

class OrderItemSnapshot
{
    public const string DATA_KEY = 'garan_warranty_label';

    public function __construct(
        protected \MageSuite\Garan\Model\WarrantyLabel\DataMapper $dataMapper,
        protected \MageSuite\Garan\Api\Data\WarrantyLabelInterfaceFactory $warrantyLabelFactory,
        protected \Magento\Framework\Serialize\Serializer\Json $json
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

        return is_array($data) ? $this->warrantyLabelFactory->create($data) : null;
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
