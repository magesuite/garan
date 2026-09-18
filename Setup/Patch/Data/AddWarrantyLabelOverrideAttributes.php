<?php

declare(strict_types=1);

namespace MageSuite\Garan\Setup\Patch\Data;

class AddWarrantyLabelOverrideAttributes implements \Magento\Framework\Setup\Patch\DataPatchInterface
{
    public const IMAGE_OVERRIDE_ATTRIBUTE_CODE = 'garan_image_override';
    public const DURATION_YEARS_OVERRIDE_ATTRIBUTE_CODE = 'garan_duration_years_override';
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
            self::IMAGE_OVERRIDE_ATTRIBUTE_CODE,
            [
                'type' => 'varchar',
                'label' => 'Label Image Override',
                'input' => 'text',
                'required' => false,
                'sort_order' => 20,
                'global' => \Magento\Eav\Model\Entity\Attribute\ScopedAttributeInterface::SCOPE_STORE,
                'user_defined' => true,
                'visible' => true,
                'visible_on_front' => false,
                'used_in_product_listing' => false,
                'group' => self::ATTRIBUTE_GROUP,
                'note' => 'Overrides the image of the warranty label resolved for this product via rules. '
                    . 'Upload an image, or enter a full URL to use an externally hosted image instead.',
            ]
        );

        $this->eavSetup->addAttribute(
            $entityType,
            self::DURATION_YEARS_OVERRIDE_ATTRIBUTE_CODE,
            [
                'type' => 'int',
                'label' => 'Duration Years Override',
                'input' => 'text',
                'frontend_class' => 'validate-digits',
                'required' => false,
                'sort_order' => 30,
                'global' => \Magento\Eav\Model\Entity\Attribute\ScopedAttributeInterface::SCOPE_STORE,
                'user_defined' => true,
                'visible' => true,
                'visible_on_front' => false,
                'used_in_product_listing' => false,
                'group' => self::ATTRIBUTE_GROUP,
                'note' => 'Overrides the duration (years) of the warranty label resolved for this product via rules.',
            ]
        );

        $this->assignAttributesToAttributeSets($entityType);
    }

    protected function assignAttributesToAttributeSets(string $entityType): void
    {
        $entityTypeId = \Magento\Catalog\Api\Data\ProductAttributeInterface::ENTITY_TYPE_CODE;
        $attributeSetIds = $this->eavSetup->getAllAttributeSetIds($entityTypeId);

        foreach ($attributeSetIds as $attributeSetId) {
            $this->eavSetup->addAttributeToGroup(
                $entityTypeId,
                $attributeSetId,
                self::ATTRIBUTE_GROUP,
                self::IMAGE_OVERRIDE_ATTRIBUTE_CODE,
                20
            );
            $this->eavSetup->addAttributeToGroup(
                $entityTypeId,
                $attributeSetId,
                self::ATTRIBUTE_GROUP,
                self::DURATION_YEARS_OVERRIDE_ATTRIBUTE_CODE,
                30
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
