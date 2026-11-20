<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerTest\Zed\Configuration\Business;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\ConfigurationScopeTransfer;
use Generated\Shared\Transfer\ConfigurationValueRequestTransfer;
use Orm\Zed\Configuration\Persistence\SpyConfigurationValue;
use ReflectionProperty;
use Spryker\Service\UtilEncryption\UtilEncryptionServiceInterface;
use Spryker\Shared\Configuration\ConfigurationConfig as SprykerConfigurationConfig;
use Spryker\Shared\Configuration\Reader\AbstractConfigurationValueResolver;
use Spryker\Zed\Configuration\Business\ConfigurationBusinessFactory;
use Spryker\Zed\Configuration\Business\ConfigurationFacade;
use Spryker\Zed\Configuration\ConfigurationConfig;
use Spryker\Zed\Configuration\ConfigurationDependencyProvider;
use SprykerTest\Zed\Configuration\ConfigurationBusinessTester;

/**
 * Auto-generated group annotations
 *
 * @group SprykerTest
 * @group Zed
 * @group Configuration
 * @group Business
 * @group Facade
 * @group GetConfigurationValuesFacadeTest
 * Add your own group annotations below this line
 */
class GetConfigurationValuesFacadeTest extends Unit
{
    protected ConfigurationBusinessTester $tester;

    protected function _before(): void
    {
        $this->clearStaticCaches();
    }

    /**
     * The tests resolve against a fixture schema, and the static caches outlive the test: without the reset, a later
     * test of the same process resolves its settings against this fixture.
     */
    protected function _after(): void
    {
        $this->clearStaticCaches();
    }

    public function testGetConfigurationValuesReturnsDefaultsForAllMatchingKeys(): void
    {
        // Arrange
        $facade = $this->createFacade();
        $requestTransfer = (new ConfigurationValueRequestTransfer())
            ->setKey('catalog:general:display');

        // Act
        $result = $facade->getConfigurationValues($requestTransfer);

        // Assert
        $this->assertArrayHasKey('items_per_page', $result);
        $this->assertArrayHasKey('sort_order', $result);
        $this->assertArrayHasKey('description', $result);
        $this->assertSame('12', $result['items_per_page']);
        $this->assertSame('name_asc', $result['sort_order']);
        $this->assertSame('', $result['description']);
    }

    public function testGetConfigurationValuesReturnsStoredValuesOverDefaults(): void
    {
        // Arrange
        $this->createConfigurationValueEntity('catalog:general:display:items_per_page', 'global', '50');

        $facade = $this->createFacade();
        $requestTransfer = (new ConfigurationValueRequestTransfer())
            ->setKey('catalog:general:display');

        // Act
        $result = $facade->getConfigurationValues($requestTransfer);

        // Assert
        $this->assertSame('50', $result['items_per_page']);
        $this->assertSame('name_asc', $result['sort_order']);
    }

    public function testGetConfigurationValuesResolvesStoreScopeForEachKey(): void
    {
        // Arrange
        $this->createConfigurationValueEntity('catalog:general:display:items_per_page', 'store', '100', 'DE');

        $facade = $this->createFacade();
        $requestTransfer = (new ConfigurationValueRequestTransfer())
            ->setKey('catalog:general:display')
            ->addScope(
                (new ConfigurationScopeTransfer())
                    ->setKey('store')
                    ->setIdentifier('DE'),
            );

        // Act
        $result = $facade->getConfigurationValues($requestTransfer);

        // Assert
        $this->assertSame('100', $result['items_per_page']);
        $this->assertSame('name_asc', $result['sort_order']);
    }

    public function testGetConfigurationValuesFallsBackToGlobalScopePerKey(): void
    {
        // Arrange
        $this->createConfigurationValueEntity('catalog:general:display:items_per_page', 'global', '30');

        $facade = $this->createFacade();
        $requestTransfer = (new ConfigurationValueRequestTransfer())
            ->setKey('catalog:general:display')
            ->addScope(
                (new ConfigurationScopeTransfer())
                    ->setKey('store')
                    ->setIdentifier('AT'),
            );

        // Act
        $result = $facade->getConfigurationValues($requestTransfer);

        // Assert
        $this->assertSame('30', $result['items_per_page']);
    }

    public function testGetConfigurationValuesReturnsEmptyArrayForUnmatchedPrefix(): void
    {
        // Arrange
        $facade = $this->createFacade();
        $requestTransfer = (new ConfigurationValueRequestTransfer())
            ->setKey('unknown:prefix:that:matches:nothing');

        // Act
        $result = $facade->getConfigurationValues($requestTransfer);

        // Assert
        $this->assertSame([], $result);
    }

    protected function createFacade(): ConfigurationFacade
    {
        $configMock = $this->createConfigMock();

        $factory = new ConfigurationBusinessFactory();
        $factory->setConfig($configMock);

        $this->tester->setDependency(ConfigurationDependencyProvider::PLUGINS_CONFIGURATION_VALUE_REQUEST_EXPANDER, []);
        $this->tester->setDependency(ConfigurationDependencyProvider::SERVICE_UTIL_ENCRYPTION, $this->createMock(UtilEncryptionServiceInterface::class));

        $facade = $this->tester->getFacade();
        $facade->setFactory($factory);

        return $facade;
    }

    protected function createConfigMock(): ConfigurationConfig
    {
        $configMock = $this->createMock(ConfigurationConfig::class);
        $configMock->method('isCacheEnabled')->willReturn(false);
        $configMock->method('getScopeHierarchy')->willReturn([
            'global' => null,
            'store' => 'global',
        ]);
        $configMock->method('getAvailableScopes')->willReturn(['global', 'store']);
        $configMock->method('getMergedSchemaFilePath')->willReturn($this->getTestSchemaFilePath());
        $configMock->method('getSharedModuleConfig')->willReturn($this->createSharedConfigMock());

        return $configMock;
    }

    protected function createSharedConfigMock(): SprykerConfigurationConfig
    {
        $sharedConfigMock = $this->createMock(SprykerConfigurationConfig::class);
        $sharedConfigMock->method('getMergedSchemaFilePath')->willReturn($this->getTestSchemaFilePath());
        $sharedConfigMock->method('getSettingsMapFilePath')->willReturn($this->getTestSettingsMapFilePath());
        $sharedConfigMock->method('getScopeHierarchy')->willReturn([
            'global' => null,
            'store' => 'global',
        ]);
        $sharedConfigMock->method('getAvailableScopes')->willReturn(['global', 'store']);

        return $sharedConfigMock;
    }

    protected function getTestSchemaFilePath(): string
    {
        return __DIR__ . '/../_data/test-schema.php';
    }

    protected function getTestSettingsMapFilePath(): string
    {
        return __DIR__ . '/../_data/test-settings-map.php';
    }

    protected function createConfigurationValueEntity(string $settingKey, string $scope, string $value, ?string $scopeIdentifier = null): void
    {
        $entity = new SpyConfigurationValue();
        $entity->setSettingKey($settingKey);
        $entity->setScope($scope);
        $entity->setScopeIdentifier($scopeIdentifier);
        $entity->setValue($value);
        $entity->save();
    }

    protected function clearStaticCaches(): void
    {
        (new ReflectionProperty(AbstractConfigurationValueResolver::class, 'settingCache'))->setValue(null, null);
        (new ReflectionProperty(AbstractConfigurationValueResolver::class, 'resolvedValueCache'))->setValue(null, []);
    }
}
