<?php

declare(strict_types=1);

namespace MageSuite\Garan\Test\Unit\Model\Source;

class LabelTypeCategoryTest extends \PHPUnit\Framework\TestCase
{
    public function testToOptionArrayReturnsStatutoryAndVoluntary(): void
    {
        $source = new \MageSuite\Garan\Model\Source\LabelTypeCategory();

        $values = array_column($source->toOptionArray(), 'value');

        $this->assertContains(\MageSuite\Garan\Api\Data\LabelTypeInterface::CATEGORY_STATUTORY, $values);
        $this->assertContains(\MageSuite\Garan\Api\Data\LabelTypeInterface::CATEGORY_VOLUNTARY, $values);
        $this->assertCount(2, $values);
    }
}
