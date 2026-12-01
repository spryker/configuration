<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerTest\Zed\Configuration\Business;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\ConfigurationSettingConditionsTransfer;
use Generated\Shared\Transfer\ConfigurationSettingCriteriaTransfer;
use ReflectionProperty;
use Spryker\Service\UtilEncryption\UtilEncryptionServiceInterface;
use Spryker\Shared\Configuration\ConfigurationConfig as SprykerConfigurationConfig;
use Spryker\Shared\Configuration\Reader\AbstractConfigurationValueResolver;
use Spryker\Zed\Configuration\Business\ConfigurationBusinessFactory;
use Spryker\Zed\Configuration\Business\ConfigurationFacadeInterface;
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
 * @group GetConfigurationSettingCollectionFacadeTest
 * Add your own group annotations below this line
 */
class GetConfigurationSettingCollectionFacadeTest extends Unit
{
    protected const string KEY_PUBLIC = 'catalog:email:notifications:sender_email';

    protected const string KEY_SECRET = 'catalog:email:notifications:api_key';

    protected const string KEY_STATIC_SECRET = 'CATALOG_EMAIL_NOTIFICATIONS_WEBHOOK_SECRET';

    protected const string KEY_UNKNOWN = 'catalog:email:notifications:unknown';

    protected ConfigurationBusinessTester $tester;

    protected function _before(): void
    {
        $this->clearStaticCaches();
    }

    /**
     * The tests resolve against a fixture settings map, and the static caches outlive the test: without the reset, a
     * later test of the same process resolves its settings against this fixture.
     */
    protected function _after(): void
    {
        $this->clearStaticCaches();
    }

    public function testGivenCompoundKeysWhenGettingConfigurationSettingCollectionThenSettingsWithTheirSecretFlagAreReturned(): void
    {
        // Arrange
        $configurationSettingCriteriaTransfer = $this->createConfigurationSettingCriteriaTransfer([static::KEY_PUBLIC, static::KEY_SECRET]);

        // Act
        $configurationSettingCollectionTransfer = $this->createFacade()->getConfigurationSettingCollection($configurationSettingCriteriaTransfer);

        // Assert
        $this->assertSame(
            [static::KEY_PUBLIC => false, static::KEY_SECRET => true],
            $this->getSecretFlagsByKey($configurationSettingCollectionTransfer->getSettings()->getArrayCopy()),
        );
    }

    /**
     * The settings map keys a setting with a `static_key` by that key, which is the key `getConfigurationValue()` resolves.
     */
    public function testGivenStaticKeyWhenGettingConfigurationSettingCollectionThenSettingOfTheStaticKeyIsReturned(): void
    {
        // Arrange
        $configurationSettingCriteriaTransfer = $this->createConfigurationSettingCriteriaTransfer([static::KEY_STATIC_SECRET]);

        // Act
        $configurationSettingCollectionTransfer = $this->createFacade()->getConfigurationSettingCollection($configurationSettingCriteriaTransfer);

        // Assert
        $this->assertSame(
            [static::KEY_STATIC_SECRET => true],
            $this->getSecretFlagsByKey($configurationSettingCollectionTransfer->getSettings()->getArrayCopy()),
        );
    }

    public function testGivenKnownUnknownAndRepeatedKeysWhenGettingConfigurationSettingCollectionThenOnlyEachKnownSettingIsReturnedOnce(): void
    {
        // Arrange
        $configurationSettingCriteriaTransfer = $this->createConfigurationSettingCriteriaTransfer([static::KEY_UNKNOWN, static::KEY_SECRET, static::KEY_SECRET]);

        // Act
        $configurationSettingCollectionTransfer = $this->createFacade()->getConfigurationSettingCollection($configurationSettingCriteriaTransfer);

        // Assert
        $this->assertSame(
            [static::KEY_SECRET => true],
            $this->getSecretFlagsByKey($configurationSettingCollectionTransfer->getSettings()->getArrayCopy()),
        );
    }

    /**
     * @param array<string> $settingKeys
     */
    protected function createConfigurationSettingCriteriaTransfer(array $settingKeys): ConfigurationSettingCriteriaTransfer
    {
        return (new ConfigurationSettingCriteriaTransfer())
            ->setConfigurationSettingConditions((new ConfigurationSettingConditionsTransfer())->setSettingKeys($settingKeys));
    }

    /**
     * @param array<\Generated\Shared\Transfer\ConfigurationSettingTransfer> $configurationSettingTransfers
     *
     * @return array<string, bool>
     */
    protected function getSecretFlagsByKey(array $configurationSettingTransfers): array
    {
        $secretFlagsByKey = [];

        foreach ($configurationSettingTransfers as $configurationSettingTransfer) {
            $secretFlagsByKey[$configurationSettingTransfer->getKeyOrFail()] = $configurationSettingTransfer->getIsSecretOrFail();
        }

        return $secretFlagsByKey;
    }

    protected function createFacade(): ConfigurationFacadeInterface
    {
        $factory = new ConfigurationBusinessFactory();
        $factory->setConfig($this->createConfigMock());

        $this->tester->setDependency(ConfigurationDependencyProvider::PLUGINS_CONFIGURATION_VALUE_REQUEST_EXPANDER, []);
        $this->tester->setDependency(ConfigurationDependencyProvider::SERVICE_UTIL_ENCRYPTION, $this->createMock(UtilEncryptionServiceInterface::class));

        $facade = $this->tester->getFacade();
        $facade->setFactory($factory);

        return $facade;
    }

    protected function createConfigMock(): ConfigurationConfig
    {
        $sharedConfigMock = $this->createMock(SprykerConfigurationConfig::class);
        $sharedConfigMock->method('getSettingsMapFilePath')->willReturn(__DIR__ . '/../_data/test-settings-map.php');

        $configMock = $this->createMock(ConfigurationConfig::class);
        $configMock->method('isCacheEnabled')->willReturn(false);
        $configMock->method('getSharedModuleConfig')->willReturn($sharedConfigMock);

        return $configMock;
    }

    protected function clearStaticCaches(): void
    {
        (new ReflectionProperty(AbstractConfigurationValueResolver::class, 'settingCache'))->setValue(null, null);
        (new ReflectionProperty(AbstractConfigurationValueResolver::class, 'resolvedValueCache'))->setValue(null, []);
    }
}
