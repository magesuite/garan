<?php

declare(strict_types=1);

namespace MageSuite\Garan\Test\Unit\Helper;

class ConfigurationTest extends \PHPUnit\Framework\TestCase
{
    public function testIsEnabledReadsStoreScopedFlag(): void
    {
        $scopeConfig = $this->createMock(\Magento\Framework\App\Config\ScopeConfigInterface::class);
        $scopeConfig->expects($this->once())
            ->method('isSetFlag')
            ->with(
                \MageSuite\Garan\Helper\Configuration::XML_PATH_IS_ENABLED,
                \Magento\Store\Model\ScopeInterface::SCOPE_STORE,
                5
            )
            ->willReturn(true);

        $configuration = new \MageSuite\Garan\Helper\Configuration($scopeConfig);

        $this->assertTrue($configuration->isEnabled(5));
    }

    public function testIsEnabledReturnsFalseWhenDisabled(): void
    {
        $scopeConfig = $this->createMock(\Magento\Framework\App\Config\ScopeConfigInterface::class);
        $scopeConfig->method('isSetFlag')->willReturn(false);

        $configuration = new \MageSuite\Garan\Helper\Configuration($scopeConfig);

        $this->assertFalse($configuration->isEnabled());
    }
}
