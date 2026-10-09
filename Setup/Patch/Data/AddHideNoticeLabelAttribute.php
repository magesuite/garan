<?php

declare(strict_types=1);

namespace MageSuite\Garan\Setup\Patch\Data;

class AddHideNoticeLabelAttribute implements \Magento\Framework\Setup\Patch\DataPatchInterface
{
    protected \Magento\Eav\Setup\EavSetup $eavSetup;

    public function __construct(
        protected \Magento\Framework\Setup\ModuleDataSetupInterface $moduleDataSetup,
        protected \Magento\Eav\Setup\EavSetupFactory $eavSetupFactory
    ) {
        $this->eavSetup = $this->eavSetupFactory->create(['setup' => $this->moduleDataSetup]);
    }

    public function apply(): void
    {
        $this->eavSetup->addAttribute(
            \Magento\Catalog\Model\Product::ENTITY,
            \MageSuite\Garan\Model\NoticeLabel\HiddenNoticeLabelChecker::ATTRIBUTE_CODE,
            [
                'type' => 'int',
                'label' => 'Hide Legal Guarantee Notice',
                'input' => 'boolean',
                'source' => \Magento\Eav\Model\Entity\Attribute\Source\Boolean::class,
                'default' => 0,
                'required' => false,
                'sort_order' => 50,
                'global' => \Magento\Eav\Model\Entity\Attribute\ScopedAttributeInterface::SCOPE_STORE,
                'user_defined' => true,
                'visible' => true,
                'visible_on_front' => false,
                'used_in_product_listing' => false,
                'group' => \MageSuite\Garan\Setup\Patch\Data\AddWarrantyLabelOverrideAttributes::ATTRIBUTE_GROUP,
                'note' => 'Hides the legal guarantee notice on this product page, and in checkout and order emails when every ordered product has it set.',
            ]
        );

        $this->assignAttributeToAttributeSets();
    }

    protected function assignAttributeToAttributeSets(): void
    {
        $entityTypeId = \Magento\Catalog\Api\Data\ProductAttributeInterface::ENTITY_TYPE_CODE;

        foreach ($this->eavSetup->getAllAttributeSetIds($entityTypeId) as $attributeSetId) {
            $this->eavSetup->addAttributeToGroup(
                $entityTypeId,
                $attributeSetId,
                \MageSuite\Garan\Setup\Patch\Data\AddWarrantyLabelOverrideAttributes::ATTRIBUTE_GROUP,
                \MageSuite\Garan\Model\NoticeLabel\HiddenNoticeLabelChecker::ATTRIBUTE_CODE,
                50
            );
        }
    }

    public function getAliases(): array
    {
        return [];
    }

    public static function getDependencies(): array
    {
        return [\MageSuite\Garan\Setup\Patch\Data\AddWarrantyLabelTitleOverrideAttribute::class];
    }
}
