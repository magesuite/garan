<?php

declare(strict_types=1);

namespace MageSuite\Garan\Test\Integration\Model\WarrantyLabel;

class OrderItemSnapshotTest extends \PHPUnit\Framework\TestCase
{
    protected ?\Magento\Framework\ObjectManagerInterface $objectManager = null;

    protected ?\MageSuite\Garan\Model\WarrantyLabel\OrderItemSnapshot $orderItemSnapshot = null;

    protected function setUp(): void
    {
        $this->objectManager = \Magento\TestFramework\Helper\Bootstrap::getObjectManager();
        $this->orderItemSnapshot = $this->objectManager->get(\MageSuite\Garan\Model\WarrantyLabel\OrderItemSnapshot::class);
    }

    #[\Magento\TestFramework\Fixture\Config('garan/warranty_label/disable_label_generator', '1', 'store', 'default')]
    public function testSnapshotOfGeneratedLabelIsHiddenWhenLabelGeneratorIsDisabled(): void
    {
        $this->assertNull($this->orderItemSnapshot->read($this->createOrderItem(null)));
    }

    #[\Magento\TestFramework\Fixture\Config('garan/warranty_label/disable_label_generator', '1', 'store', 'default')]
    public function testSnapshotWithImageOverrideIsKeptWhenLabelGeneratorIsDisabled(): void
    {
        $warrantyLabel = $this->orderItemSnapshot->read($this->createOrderItem('https://example.com/media/label.png'));

        $this->assertNotNull($warrantyLabel);
        $this->assertSame('https://example.com/media/label.png', $warrantyLabel->getImageUrl());
    }

    protected function createOrderItem(?string $imageUrl): \Magento\Sales\Model\Order\Item
    {
        $snapshot = $this->objectManager->get(\Magento\Framework\Serialize\Serializer\Json::class)->serialize([
            'code' => 'garan_snapshot_test',
            'durationYears' => 2,
            'title' => 'Snapshot Test Label',
            'imageUrl' => $imageUrl,
            'url' => null,
        ]);

        $orderItem = $this->objectManager->create(\Magento\Sales\Model\Order\Item::class);
        $orderItem->setStoreId(1);
        $orderItem->setData(\MageSuite\Garan\Model\WarrantyLabel\OrderItemSnapshot::DATA_KEY, $snapshot);

        return $orderItem;
    }
}
