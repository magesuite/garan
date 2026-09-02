<?php

declare(strict_types=1);

namespace MageSuite\Garan\Test\Unit\Plugin\Magento\Checkout\Model\DefaultConfigProvider;

class FlattenWarrantyLabelExtensionAttributesTest extends \PHPUnit\Framework\TestCase
{
    protected \MageSuite\Garan\Plugin\Magento\Checkout\Model\DefaultConfigProvider\FlattenWarrantyLabelExtensionAttributes $plugin;

    protected function setUp(): void
    {
        $warrantyLabelDataMapper = $this->createMock(\MageSuite\Garan\Model\WarrantyLabel\DataMapper::class);
        $warrantyLabelDataMapper->method('toArray')->willReturnCallback(
            static fn (\MageSuite\Garan\Api\Data\WarrantyLabelInterface $warrantyLabel): array => ['code' => $warrantyLabel->getCode()]
        );

        $this->plugin = new \MageSuite\Garan\Plugin\Magento\Checkout\Model\DefaultConfigProvider\FlattenWarrantyLabelExtensionAttributes(
            $warrantyLabelDataMapper
        );
    }

    public function testKeepsOtherExtensionAttributesAlongsideTheFlattenedWarrantyLabel(): void
    {
        $warrantyLabel = $this->createMock(\MageSuite\Garan\Api\Data\WarrantyLabelInterface::class);
        $warrantyLabel->method('getCode')->willReturn('statutory_2y');

        $extensionAttributes = new \Magento\Quote\Api\Data\CartItemExtension();
        $extensionAttributes->setDiscounts(['amount' => 5]);
        $extensionAttributes->setWarrantyLabel($warrantyLabel);

        $subject = $this->createMock(\Magento\Checkout\Model\DefaultConfigProvider::class);

        $result = $this->plugin->afterGetConfig($subject, [
            'quoteItemData' => [
                ['extension_attributes' => $extensionAttributes],
            ],
        ]);

        $itemExtensionAttributes = $result['quoteItemData'][0]['extension_attributes'];

        $this->assertSame(['amount' => 5], $itemExtensionAttributes['discounts']);
        $this->assertSame(['code' => 'statutory_2y'], $itemExtensionAttributes['warranty_label']);
    }

    public function testLeavesItemUntouchedWhenThereIsNoWarrantyLabel(): void
    {
        $extensionAttributes = new \Magento\Quote\Api\Data\CartItemExtension();
        $extensionAttributes->setDiscounts(['amount' => 5]);

        $subject = $this->createMock(\Magento\Checkout\Model\DefaultConfigProvider::class);

        $result = $this->plugin->afterGetConfig($subject, [
            'quoteItemData' => [
                ['extension_attributes' => $extensionAttributes],
            ],
        ]);

        $this->assertSame($extensionAttributes, $result['quoteItemData'][0]['extension_attributes']);
    }
}
