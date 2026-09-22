<?php

declare(strict_types=1);

namespace MageSuite\Garan\Test\Integration;

class OrderPlacementFixtureBuilder
{
    protected const array TEST_ADDRESS = [
        'firstname' => 'John',
        'lastname' => 'Doe',
        'street' => '123 Test Street',
        'city' => 'Los Angeles',
        'region' => 'California',
        'region_id' => 12,
        'postcode' => '90001',
        'country_id' => 'US',
        'telephone' => '5555555555',
    ];

    public function __construct(
        protected \Magento\Quote\Api\CartManagementInterface $cartManagement,
        protected \Magento\Quote\Api\CartRepositoryInterface $cartRepository,
        protected \Magento\Catalog\Api\ProductRepositoryInterface $productRepository,
        protected \Magento\Sales\Api\OrderRepositoryInterface $orderRepository
    ) {
    }

    public function placeOrderForCustomer(int $customerId, string $productSku, float $qty = 1.0): \Magento\Sales\Api\Data\OrderInterface
    {
        $cartId = (int)$this->cartManagement->createEmptyCartForCustomer($customerId);

        return $this->placeOrderForCart($cartId, $productSku, $qty);
    }

    public function placeOrderAsGuest(string $customerEmail, string $productSku, float $qty = 1.0): \Magento\Sales\Api\Data\OrderInterface
    {
        $cartId = (int)$this->cartManagement->createEmptyCart();
        $quote = $this->cartRepository->get($cartId);
        $quote->setCustomerIsGuest(true);
        $quote->setCustomerEmail($customerEmail);
        $quote->setCustomerFirstname(self::TEST_ADDRESS['firstname']);
        $quote->setCustomerLastname(self::TEST_ADDRESS['lastname']);
        $this->cartRepository->save($quote);

        return $this->placeOrderForCart($cartId, $productSku, $qty);
    }

    protected function placeOrderForCart(int $cartId, string $productSku, float $qty): \Magento\Sales\Api\Data\OrderInterface
    {
        $quote = $this->cartRepository->get($cartId);
        $quote->addProduct($this->productRepository->get($productSku), $qty);

        $this->applyShippingAndPayment($quote);

        $quote->collectTotals();
        $this->cartRepository->save($quote);

        return $this->orderRepository->get($this->cartManagement->placeOrder($cartId));
    }

    protected function applyShippingAndPayment(\Magento\Quote\Model\Quote $quote): void
    {
        $shippingAddress = $quote->getShippingAddress();
        $shippingAddress->addData(self::TEST_ADDRESS);
        $shippingAddress->setCollectShippingRates(true);
        $shippingAddress->setShippingMethod('flatrate_flatrate');
        $shippingAddress->collectShippingRates();

        $quote->getBillingAddress()->addData(self::TEST_ADDRESS);

        $quote->setPaymentMethod('checkmo');
        $quote->setInventoryProcessed(false);
        $quote->getPayment()->importData(['method' => 'checkmo']);
    }
}
