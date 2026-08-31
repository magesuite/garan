<?php

declare(strict_types=1);

namespace MageSuite\Garan\Test\Unit\Model\Indexer\ProductLabel;

class RuleMatcherTest extends \PHPUnit\Framework\TestCase
{
    public function testFirstMatchingRuleWins(): void
    {
        $product = $this->createMock(\Magento\Catalog\Model\Product::class);

        $nonMatchingRule = $this->createRule(1, false, 1);
        $matchingRule = $this->createRule(2, true, 5);
        $ruleMatcher = $this->createRuleMatcher();

        $match = $ruleMatcher->match([$nonMatchingRule, $matchingRule], $product);

        $this->assertSame(['rule_id' => 2, 'label_type_id' => 5], $match);
    }

    public function testReturnsNullWhenNoRuleMatches(): void
    {
        $product = $this->createMock(\Magento\Catalog\Model\Product::class);
        $ruleMatcher = $this->createRuleMatcher();

        $match = $ruleMatcher->match([$this->createRule(1, false, 1)], $product);

        $this->assertNull($match);
    }

    public function testPreloadCategoryMembershipsDelegatesToTheCache(): void
    {
        $categoryMembershipCache = $this->createMock(\MageSuite\Garan\Model\Indexer\ProductLabel\CategoryMembershipCache::class);
        $categoryMembershipCache->expects($this->once())->method('preload')->with([10, 20]);

        $ruleMatcher = $this->createRuleMatcher($categoryMembershipCache);

        $ruleMatcher->preloadCategoryMemberships([10, 20]);
    }

    protected function createRule(int $ruleId, bool $validates, int $labelTypeId): \MageSuite\Garan\Model\Rule
    {
        $rule = $this->createMock(\MageSuite\Garan\Model\Rule::class);
        $rule->method('getId')->willReturn($ruleId);
        $rule->method('validate')->willReturn($validates);
        $rule->method('getLabelTypeId')->willReturn($labelTypeId);

        return $rule;
    }

    protected function createRuleMatcher(
        ?\MageSuite\Garan\Model\Indexer\ProductLabel\CategoryMembershipCache $categoryMembershipCache = null
    ): \MageSuite\Garan\Model\Indexer\ProductLabel\RuleMatcher {
        return new \MageSuite\Garan\Model\Indexer\ProductLabel\RuleMatcher(
            $this->createMock(\MageSuite\Garan\Model\ResourceModel\Rule\CollectionFactory::class),
            $categoryMembershipCache ?? $this->createMock(\MageSuite\Garan\Model\Indexer\ProductLabel\CategoryMembershipCache::class)
        );
    }
}
