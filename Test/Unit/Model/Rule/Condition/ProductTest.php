<?php

declare(strict_types=1);

namespace MageSuite\Garan\Test\Unit\Model\Rule\Condition;

class ProductTest extends \PHPUnit\Framework\TestCase
{
    public function testGetTypeReturnsItsOwnClassSoReloadedRulesKeepTheCustomNormalization(): void
    {
        $condition = $this->createConditionMock();

        $this->assertSame(\MageSuite\Garan\Model\Rule\Condition\Product::class, $condition->getType());
    }

    public function testSetAttributeValueReadsDirectlyFromModelInsteadOfPreloadedCache(): void
    {
        $condition = $this->createConditionMock();
        $condition->setData('attribute', 'color');

        $attribute = $this->createMock(\Magento\Eav\Model\Entity\Attribute\AbstractAttribute::class);
        $attribute->method('getAttributeCode')->willReturn('color');
        $condition->method('getAttributeObject')->willReturn($attribute);

        $resource = $this->createMock(\Magento\Catalog\Model\ResourceModel\Product::class);
        $resource->method('getAttribute')->willReturn(null);

        $model = $this->createMock(\Magento\Catalog\Model\Product::class);
        $model->method('getData')->with('color')->willReturn('red');
        $model->expects($this->once())->method('setData')->with('color', 'red');
        $model->method('getResource')->willReturn($resource);

        $reflection = new \ReflectionMethod($condition, '_setAttributeValue');
        $reflection->invoke($condition, $model);
    }

    protected function createConditionMock(): \MageSuite\Garan\Model\Rule\Condition\Product
    {
        return $this->getMockBuilder(\MageSuite\Garan\Model\Rule\Condition\Product::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getAttributeObject'])
            ->getMock();
    }
}
