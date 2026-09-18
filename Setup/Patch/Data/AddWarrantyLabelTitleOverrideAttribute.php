<?php

declare(strict_types=1);

namespace MageSuite\Garan\Setup\Patch\Data;

class AddWarrantyLabelTitleOverrideAttribute implements \Magento\Framework\Setup\Patch\DataPatchInterface
{
    public const TITLE_OVERRIDE_ATTRIBUTE_CODE = 'garan_title_override';

    protected \Magento\Eav\Setup\EavSetup $eavSetup;

    public function __construct(
        protected \Magento\Framework\Setup\ModuleDataSetupInterface $moduleDataSetup,
        protected \Magento\Eav\Setup\EavSetupFactory $eavSetupFactory
    ) {
        $this->eavSetup = $this->eavSetupFactory->create(['setup' => $this->moduleDataSetup]);
    }

    public function apply(): void
    {
        $entityType = \Magento\Catalog\Model\Product::ENTITY;

        $this->eavSetup->addAttribute(
            $entityType,
            self::TITLE_OVERRIDE_ATTRIBUTE_CODE,
            [
                'type' => 'varchar',
                'label' => 'Label Text Override',
                'input' => 'text',
                'required' => false,
                'sort_order' => 40,
                'global' => \Magento\Eav\Model\Entity\Attribute\ScopedAttributeInterface::SCOPE_STORE,
                'user_defined' => true,
                'visible' => true,
                'visible_on_front' => false,
                'used_in_product_listing' => false,
                'group' => \MageSuite\Garan\Setup\Patch\Data\AddWarrantyLabelOverrideAttributes::ATTRIBUTE_GROUP,
                'note' => 'Overrides the text of the warranty label resolved for this product via rules.',
            ]
        );

        $this->assignAttributeToAttributeSets($entityType);
    }

    protected function assignAttributeToAttributeSets(string $entityType): void
    {
        $entityTypeId = \Magento\Catalog\Api\Data\ProductAttributeInterface::ENTITY_TYPE_CODE;
        $attributeSetIds = $this->eavSetup->getAllAttributeSetIds($entityTypeId);

        foreach ($attributeSetIds as $attributeSetId) {
            $this->eavSetup->addAttributeToGroup(
                $entityTypeId,
                $attributeSetId,
                \MageSuite\Garan\Setup\Patch\Data\AddWarrantyLabelOverrideAttributes::ATTRIBUTE_GROUP,
                self::TITLE_OVERRIDE_ATTRIBUTE_CODE,
                40
            );
        }
    }

    public function getAliases(): array
    {
        return [];
    }

    public static function getDependencies(): array
    {
        return [\MageSuite\Garan\Setup\Patch\Data\AddWarrantyLabelOverrideAttributes::class];
    }
}
