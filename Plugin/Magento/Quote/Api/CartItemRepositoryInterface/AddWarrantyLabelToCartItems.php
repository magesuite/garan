<?php

declare(strict_types=1);

namespace MageSuite\Garan\Plugin\Magento\Quote\Api\CartItemRepositoryInterface;

class AddWarrantyLabelToCartItems
{
    public function __construct(
        protected \MageSuite\Garan\Api\WarrantyLabelResolverInterface $warrantyLabelResolver,
        protected \Magento\Quote\Api\Data\CartItemExtensionFactory $cartItemExtensionFactory,
        protected \MageSuite\Garan\Helper\Configuration $configuration
    ) {
    }

    public function afterGetList(
        \Magento\Quote\Api\CartItemRepositoryInterface $subject,
        array $result
    ): array {
        if (!$this->configuration->isEnabled()) {
            return $result;
        }

        foreach ($result as $item) {
            $this->addWarrantyLabelToItem($item);
        }

        return $result;
    }

    protected function addWarrantyLabelToItem(\Magento\Quote\Model\Quote\Item $item): void
    {
        $warrantyLabel = $this->warrantyLabelResolver->resolveForProduct($item->getProduct());

        if ($warrantyLabel === null) {
            return;
        }

        $extensionAttributes = $item->getExtensionAttributes() ?? $this->cartItemExtensionFactory->create();
        $extensionAttributes->setWarrantyLabel($warrantyLabel);
        $item->setExtensionAttributes($extensionAttributes);
    }
}
