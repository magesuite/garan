<?php

declare(strict_types=1);

namespace MageSuite\Garan\Test\Unit\Model\Source;

class WarrantyLabelOptionsTest extends \PHPUnit\Framework\TestCase
{
    public function testGetAllOptionsIncludesEmptyOptionAndActiveLabelTypes(): void
    {
        $labelType = $this->createMock(\MageSuite\Garan\Model\LabelType::class);
        $labelType->method('getId')->willReturn(5);
        $labelType->method('getCode')->willReturn('statutory_2y');
        $labelType->method('getTitle')->willReturn('2-Year Statutory Warranty');

        $collection = $this->createMock(\MageSuite\Garan\Model\ResourceModel\LabelType\Collection::class);
        $collection->method('getIterator')->willReturn(new \ArrayIterator([$labelType]));

        $collectionFactory = $this->createMock(\MageSuite\Garan\Model\ResourceModel\LabelType\CollectionFactory::class);
        $collectionFactory->method('create')->willReturn($collection);

        $source = new \MageSuite\Garan\Model\Source\WarrantyLabelOptions($collectionFactory);

        $options = $source->getAllOptions();

        $this->assertCount(2, $options);
        $this->assertSame('', $options[0]['value']);
        $this->assertSame(5, $options[1]['value']);
        $this->assertSame('statutory_2y: 2-Year Statutory Warranty', $options[1]['label']);
    }
}
