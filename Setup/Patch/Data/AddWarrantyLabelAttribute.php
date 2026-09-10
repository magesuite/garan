<?php

declare(strict_types=1);

namespace MageSuite\Garan\Setup\Patch\Data;

class AddWarrantyLabelAttribute implements \Magento\Framework\Setup\Patch\DataPatchInterface
{
    public const ATTRIBUTE_CODE = 'garan_warranty_label';
    public const ATTRIBUTE_GROUP = 'Garan';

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
            self::ATTRIBUTE_CODE,
            [
                'type' => 'int',
                'label' => 'Warranty Label',
                'input' => 'select',
                'source' => \MageSuite\Garan\Model\Source\WarrantyLabelOptions::class,
                'required' => false,
                'sort_order' => 10,
                'global' => \Magento\Eav\Model\Entity\Attribute\ScopedAttributeInterface::SCOPE_STORE,
                'user_defined' => true,
                'visible' => true,
                'visible_on_front' => false,
                'used_in_product_listing' => false,
                'group' => self::ATTRIBUTE_GROUP,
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
                self::ATTRIBUTE_GROUP,
                self::ATTRIBUTE_CODE,
                10
            );
        }
    }

    public function getAliases(): array
    {
        return [];
    }

    public static function getDependencies(): array
    {
        return [];
    }
}
