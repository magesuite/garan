<?php

declare(strict_types=1);

namespace MageSuite\Garan\Test\Unit\Model\WarrantyLabel;

class OrderItemSnapshotTest extends \PHPUnit\Framework\TestCase
{
    protected \MageSuite\Garan\Api\Data\WarrantyLabelInterfaceFactory $warrantyLabelFactory;

    protected \MageSuite\Garan\Model\WarrantyLabel\OrderItemSnapshot $orderItemSnapshot;

    protected function setUp(): void
    {
        $this->warrantyLabelFactory = $this->createMock(\MageSuite\Garan\Api\Data\WarrantyLabelInterfaceFactory::class);
        $this->warrantyLabelFactory->method('create')->willReturnCallback(
            fn (array $arguments): \MageSuite\Garan\Api\Data\WarrantyLabelInterface
                => new \MageSuite\Garan\Model\WarrantyLabel(...$this->mapConstructorArguments($arguments))
        );

        $this->orderItemSnapshot = new \MageSuite\Garan\Model\WarrantyLabel\OrderItemSnapshot(
            new \MageSuite\Garan\Model\WarrantyLabel\DataMapper(),
            $this->warrantyLabelFactory,
            new \Magento\Framework\Serialize\Serializer\Json()
        );
    }

    public function testBuildAndReadRoundTripPreservesEveryField(): void
    {
        $warrantyLabel = new \MageSuite\Garan\Model\WarrantyLabel(
            'statutory_2y',
            'statutory',
            24,
            '2-Year Statutory Warranty',
            'https://example.com/media/label.svg',
            'https://example.com/warranty-terms'
        );

        $serialized = $this->orderItemSnapshot->build($warrantyLabel);
        $orderItem = $this->createOrderItemMock($serialized);

        $result = $this->orderItemSnapshot->read($orderItem);

        $this->assertNotNull($result);
        $this->assertSame('statutory_2y', $result->getCode());
        $this->assertSame('statutory', $result->getCategory());
        $this->assertSame(24, $result->getDurationMonths());
        $this->assertSame('2-Year Statutory Warranty', $result->getTitle());
        $this->assertSame('https://example.com/media/label.svg', $result->getImageUrl());
        $this->assertSame('https://example.com/warranty-terms', $result->getUrl());
    }

    public function testReadReturnsNullWhenNoSnapshotWasStored(): void
    {
        $orderItem = $this->createOrderItemMock(null);

        $this->assertNull($this->orderItemSnapshot->read($orderItem));
    }

    public function testReadReturnsNullForMalformedJson(): void
    {
        $orderItem = $this->createOrderItemMock('{not valid json');

        $this->assertNull($this->orderItemSnapshot->read($orderItem));
    }

    protected function createOrderItemMock(?string $serializedSnapshot): \Magento\Sales\Model\Order\Item&\PHPUnit\Framework\MockObject\MockObject
    {
        $orderItem = $this->createMock(\Magento\Sales\Model\Order\Item::class);
        $orderItem->method('getData')->with(\MageSuite\Garan\Model\WarrantyLabel\OrderItemSnapshot::DATA_KEY)
            ->willReturn($serializedSnapshot);

        return $orderItem;
    }

    protected function mapConstructorArguments(array $data): array
    {
        return [
            $data['code'],
            $data['category'],
            $data['durationMonths'],
            $data['title'],
            $data['imageUrl'],
            $data['url'],
        ];
    }
}
