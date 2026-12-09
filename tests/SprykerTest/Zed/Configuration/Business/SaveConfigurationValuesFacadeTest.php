<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerTest\Zed\Configuration\Business;

use ArrayObject;
use Codeception\Test\Unit;
use Generated\Shared\Transfer\ConfigurationValueCollectionRequestTransfer;
use Generated\Shared\Transfer\ConfigurationValueCollectionResponseTransfer;
use Generated\Shared\Transfer\ConfigurationValueDeletionTransfer;
use Generated\Shared\Transfer\ConfigurationValueRequestTransfer;
use Generated\Shared\Transfer\ConfigurationValueTransfer;
use Orm\Zed\Configuration\Persistence\SpyConfigurationValue;
use Orm\Zed\Configuration\Persistence\SpyConfigurationValueQuery;
use ReflectionProperty;
use RuntimeException;
use Spryker\Service\UtilEncryption\UtilEncryptionServiceInterface;
use Spryker\Service\UtilSanitizeXss\UtilSanitizeXssServiceInterface;
use Spryker\Shared\Configuration\ConfigurationConfig as SprykerConfigurationConfig;
use Spryker\Shared\Configuration\Reader\AbstractConfigurationValueResolver;
use Spryker\Zed\Configuration\Business\Cache\ConfigurationCacheManager;
use Spryker\Zed\Configuration\Business\ConfigurationBusinessFactory;
use Spryker\Zed\Configuration\Business\ConfigurationFacade;
use Spryker\Zed\Configuration\ConfigurationConfig;
use Spryker\Zed\Configuration\ConfigurationDependencyProvider;
use Spryker\Zed\ConfigurationExtension\Dependency\Plugin\ConfigurationValuePostSavePluginInterface;
use SprykerTest\Zed\Configuration\ConfigurationBusinessTester;

/**
 * Auto-generated group annotations
 *
 * @group SprykerTest
 * @group Zed
 * @group Configuration
 * @group Business
 * @group Facade
 * @group SaveConfigurationValuesFacadeTest
 * Add your own group annotations below this line
 */
class SaveConfigurationValuesFacadeTest extends Unit
{
    protected const string KEY_THEME_MAIN_COLOR = 'theme:storefront:colors:background_brand_primary';

    protected const string SCOPE_GLOBAL = 'global';

    protected const string STORED_COLOR = '#a1b2c3';

    protected const string KEY_SELECT_MODEL = 'ai:assistant:vendor:model';

    protected const string KEY_RADIO_PROVIDER = 'ai:assistant:vendor:provider';

    protected const string KEY_REQUIRED_SELECT_MODEL = 'ai:assistant:vendor:required_model';

    protected const string STORED_MODEL = 'model-small';

    protected const string KEY_ITEMS_PER_PAGE = 'catalog:general:display:items_per_page';

    protected const string DEFAULT_ITEMS_PER_PAGE = '12';

    protected ConfigurationBusinessTester $tester;

    protected function _before(): void
    {
        $this->clearStaticCaches();
    }

    protected function _after(): void
    {
        $this->clearStaticCaches();
    }

    public function testSaveConfigurationValuesSuccessfullyPersistsValidValues(): void
    {
        // Arrange
        $facade = $this->createFacade();

        $requestTransfer = (new ConfigurationValueCollectionRequestTransfer())
            ->addConfigurationValue(
                (new ConfigurationValueTransfer())
                    ->setSettingKey('catalog:general:display:items_per_page')
                    ->setScope('global')
                    ->setValue('24'),
            );

        // Act
        $result = $facade->saveConfigurationValues($requestTransfer);

        // Assert
        $this->assertTrue($result->getIsSuccess());
        $this->assertSame(1, $result->getSavedCount());
        $this->assertCount(0, $result->getErrors());

        $savedEntity = SpyConfigurationValueQuery::create()
            ->filterBySettingKey('catalog:general:display:items_per_page')
            ->filterByScope('global')
            ->findOne();

        $this->assertNotNull($savedEntity);
        $this->assertSame('24', $savedEntity->getValue());
    }

    public function testSaveConfigurationValuesMakesTheSavedValueVisibleToTheNextReadInTheSameProcess(): void
    {
        // Arrange
        $facade = $this->createFacade();
        $facade->saveConfigurationValues($this->createSingleValueRequest(static::KEY_ITEMS_PER_PAGE, '24'));
        $valueBeforeSave = $facade->getConfigurationValue($this->createItemsPerPageValueRequest());

        // Act
        $configurationValueCollectionResponseTransfer = $facade->saveConfigurationValues(
            $this->createSingleValueRequest(static::KEY_ITEMS_PER_PAGE, '48'),
        );

        // Assert
        $this->assertTrue($configurationValueCollectionResponseTransfer->getIsSuccess());
        $this->assertSame('24', (string)$valueBeforeSave);
        $this->assertSame('48', (string)$facade->getConfigurationValue($this->createItemsPerPageValueRequest()));
    }

    public function testSaveConfigurationValuesMakesTheSavedValueVisibleToTheNextReadWhenTheCacheIsEnabled(): void
    {
        // Arrange
        $facade = $this->createFacade(null, [], true);
        $facade->saveConfigurationValues($this->createSingleValueRequest(static::KEY_ITEMS_PER_PAGE, '24'));
        $valueBeforeSave = $facade->getConfigurationValue($this->createItemsPerPageValueRequest());

        // Act
        $facade->saveConfigurationValues($this->createSingleValueRequest(static::KEY_ITEMS_PER_PAGE, '48'));

        // Assert
        $this->assertSame('24', (string)$valueBeforeSave);
        $this->assertSame('48', (string)$facade->getConfigurationValue($this->createItemsPerPageValueRequest()));
    }

    public function testSaveConfigurationValuesClearsTheCachesWhenAPostSavePluginThrows(): void
    {
        // Arrange
        $valuesReadByPostSavePlugin = new ArrayObject();
        $readingPostSavePluginMock = $this->createMock(ConfigurationValuePostSavePluginInterface::class);
        $throwingPostSavePluginMock = $this->createMock(ConfigurationValuePostSavePluginInterface::class);
        $facade = $this->createFacade(null, [$readingPostSavePluginMock, $throwingPostSavePluginMock], true);
        $readingPostSavePluginMock->method('postSave')->willReturnCallback(
            function (ConfigurationValueCollectionResponseTransfer $configurationValueCollectionResponseTransfer) use ($facade, $valuesReadByPostSavePlugin): ConfigurationValueCollectionResponseTransfer {
                $valuesReadByPostSavePlugin->append((string)$facade->getConfigurationValue($this->createItemsPerPageValueRequest()));

                return $configurationValueCollectionResponseTransfer;
            },
        );
        $this->createConfigurationValueEntity(static::KEY_ITEMS_PER_PAGE, static::SCOPE_GLOBAL, '24');
        $throwingPostSavePluginMock->method('postSave')->willThrowException(new RuntimeException());

        // Act
        try {
            $facade->saveConfigurationValues($this->createSingleValueRequest(static::KEY_ITEMS_PER_PAGE, '48'));
            $this->fail('The save does not throw the exception of the post-save plugin again.');
        } catch (RuntimeException) {
            SpyConfigurationValueQuery::create()
                ->filterBySettingKey(static::KEY_ITEMS_PER_PAGE)
                ->filterByScope(static::SCOPE_GLOBAL)
                ->update(['Value' => '24']);
        }

        // Assert
        $this->assertSame(['48'], $valuesReadByPostSavePlugin->getArrayCopy());
        $this->assertSame('24', (string)$facade->getConfigurationValue($this->createItemsPerPageValueRequest()));
    }

    public function testSaveConfigurationValuesMakesTheDefaultValueVisibleToTheNextReadAfterTheDeletion(): void
    {
        // Arrange
        $facade = $this->createFacade();
        $facade->saveConfigurationValues($this->createSingleValueRequest(static::KEY_ITEMS_PER_PAGE, '24'));
        $valueBeforeDeletion = $facade->getConfigurationValue($this->createItemsPerPageValueRequest());
        $configurationValueCollectionRequestTransfer = (new ConfigurationValueCollectionRequestTransfer())->addDeletionKey(
            (new ConfigurationValueDeletionTransfer())
                ->setSettingKey(static::KEY_ITEMS_PER_PAGE)
                ->setScope(static::SCOPE_GLOBAL),
        );

        // Act
        $facade->saveConfigurationValues($configurationValueCollectionRequestTransfer);

        // Assert
        $this->assertSame('24', (string)$valueBeforeDeletion);
        $this->assertSame(static::DEFAULT_ITEMS_PER_PAGE, (string)$facade->getConfigurationValue($this->createItemsPerPageValueRequest()));
    }

    public function testSaveConfigurationValuesMakesTheSavedValueVisibleToThePostSavePlugins(): void
    {
        // Arrange
        $valuesReadByPostSavePlugin = new ArrayObject();
        $configurationValuePostSavePluginMock = $this->createMock(ConfigurationValuePostSavePluginInterface::class);
        $facade = $this->createFacade(null, [$configurationValuePostSavePluginMock]);
        $configurationValuePostSavePluginMock->method('postSave')->willReturnCallback(
            function (ConfigurationValueCollectionResponseTransfer $configurationValueCollectionResponseTransfer) use ($facade, $valuesReadByPostSavePlugin): ConfigurationValueCollectionResponseTransfer {
                $valuesReadByPostSavePlugin->append((string)$facade->getConfigurationValue($this->createItemsPerPageValueRequest()));

                return $configurationValueCollectionResponseTransfer;
            },
        );
        $facade->saveConfigurationValues($this->createSingleValueRequest(static::KEY_ITEMS_PER_PAGE, '24'));

        // Act
        $facade->saveConfigurationValues($this->createSingleValueRequest(static::KEY_ITEMS_PER_PAGE, '48'));

        // Assert
        $this->assertSame(['24', '48'], $valuesReadByPostSavePlugin->getArrayCopy());
    }

    public function testSaveConfigurationValuesRejectsInvalidEmail(): void
    {
        // Arrange
        $facade = $this->createFacade();

        $requestTransfer = (new ConfigurationValueCollectionRequestTransfer())
            ->addConfigurationValue(
                (new ConfigurationValueTransfer())
                    ->setSettingKey('catalog:email:notifications:sender_email')
                    ->setScope('global')
                    ->setValue('not-an-email'),
            );

        // Act
        $result = $facade->saveConfigurationValues($requestTransfer);

        // Assert
        $this->assertFalse($result->getIsSuccess());
        $this->assertSame(0, $result->getSavedCount());
        $this->assertCount(1, $result->getErrors());
        $this->assertSame('catalog:email:notifications:sender_email', $result->getErrors()[0]->getSettingKey());

        $savedEntity = SpyConfigurationValueQuery::create()
            ->filterBySettingKey('catalog:email:notifications:sender_email')
            ->findOne();

        $this->assertNull($savedEntity);
    }

    public function testGivenAStoredColorWhenSaveConfigurationValuesWithAnInvalidHexColorThenTheValueIsRejectedAndTheStoredColorIsKept(): void
    {
        // Arrange
        $facade = $this->createFacade();
        $this->createConfigurationValueEntity(static::KEY_THEME_MAIN_COLOR, static::SCOPE_GLOBAL, static::STORED_COLOR);

        $configurationValueCollectionRequestTransfer = (new ConfigurationValueCollectionRequestTransfer())
            ->addConfigurationValue(
                (new ConfigurationValueTransfer())
                    ->setSettingKey(static::KEY_THEME_MAIN_COLOR)
                    ->setScope(static::SCOPE_GLOBAL)
                    ->setValue('not-a-hex-value'),
            );

        // Act
        $configurationValueCollectionResponseTransfer = $facade->saveConfigurationValues($configurationValueCollectionRequestTransfer);

        // Assert
        $this->assertFalse($configurationValueCollectionResponseTransfer->getIsSuccess());
        $this->assertSame(0, $configurationValueCollectionResponseTransfer->getSavedCount());
        $this->assertCount(1, $configurationValueCollectionResponseTransfer->getErrors());
        $this->assertSame(static::KEY_THEME_MAIN_COLOR, $configurationValueCollectionResponseTransfer->getErrors()[0]->getSettingKey());

        $storedEntity = SpyConfigurationValueQuery::create()
            ->filterBySettingKey(static::KEY_THEME_MAIN_COLOR)
            ->filterByScope(static::SCOPE_GLOBAL)
            ->findOne();

        $this->assertSame(static::STORED_COLOR, $storedEntity->getValue());
    }

    public function testSaveConfigurationValuesRejectsBlankRequiredField(): void
    {
        // Arrange
        $facade = $this->createFacade();

        $requestTransfer = (new ConfigurationValueCollectionRequestTransfer())
            ->addConfigurationValue(
                (new ConfigurationValueTransfer())
                    ->setSettingKey('catalog:general:display:items_per_page')
                    ->setScope('global')
                    ->setValue(''),
            );

        // Act
        $result = $facade->saveConfigurationValues($requestTransfer);

        // Assert
        $this->assertFalse($result->getIsSuccess());
        $this->assertSame(0, $result->getSavedCount());
        $this->assertGreaterThan(0, $result->getErrors()->count());
    }

    public function testSaveConfigurationValuesRejectsEntireBatchWhenAnyValueIsInvalid(): void
    {
        // Arrange
        $facade = $this->createFacade();

        $requestTransfer = (new ConfigurationValueCollectionRequestTransfer())
            ->addConfigurationValue(
                (new ConfigurationValueTransfer())
                    ->setSettingKey('catalog:general:display:items_per_page')
                    ->setScope('global')
                    ->setValue('24'),
            )
            ->addConfigurationValue(
                (new ConfigurationValueTransfer())
                    ->setSettingKey('catalog:email:notifications:sender_email')
                    ->setScope('global')
                    ->setValue('not-an-email'),
            );

        // Act
        $result = $facade->saveConfigurationValues($requestTransfer);

        // Assert transactional semantics: any invalid value aborts the whole batch.
        $this->assertFalse($result->getIsSuccess());
        $this->assertSame(0, $result->getSavedCount());
        $this->assertCount(1, $result->getErrors());
        $this->assertSame('catalog:email:notifications:sender_email', $result->getErrors()[0]->getSettingKey());

        $this->assertNull(
            SpyConfigurationValueQuery::create()
                ->filterBySettingKey('catalog:general:display:items_per_page')
                ->filterByScope('global')
                ->findOne(),
        );
    }

    public function testSaveConfigurationValuesPersistsASelectValueThatIsOneOfTheOptions(): void
    {
        // Arrange
        $facade = $this->createFacade();

        // Act
        $configurationValueCollectionResponseTransfer = $facade->saveConfigurationValues(
            $this->createSingleValueRequest(static::KEY_SELECT_MODEL, 'model-large'),
        );

        // Assert
        $this->assertTrue($configurationValueCollectionResponseTransfer->getIsSuccess());
        $this->assertSame('model-large', $this->findStoredValue(static::KEY_SELECT_MODEL));
    }

    public function testGivenAStoredSelectValueWhenSaveConfigurationValuesWithAValueThatIsNotOneOfTheOptionsThenTheValueIsRejectedAndTheStoredValueIsKept(): void
    {
        // Arrange
        $facade = $this->createFacade();
        $this->createConfigurationValueEntity(static::KEY_SELECT_MODEL, static::SCOPE_GLOBAL, static::STORED_MODEL);

        // Act
        $configurationValueCollectionResponseTransfer = $facade->saveConfigurationValues(
            $this->createSingleValueRequest(static::KEY_SELECT_MODEL, 'unsupported-model'),
        );

        // Assert
        $this->assertFalse($configurationValueCollectionResponseTransfer->getIsSuccess());
        $this->assertSame(0, $configurationValueCollectionResponseTransfer->getSavedCount());
        $this->assertCount(1, $configurationValueCollectionResponseTransfer->getErrors());
        $this->assertSame(static::KEY_SELECT_MODEL, $configurationValueCollectionResponseTransfer->getErrors()[0]->getSettingKey());
        $this->assertSame(
            'The value "unsupported-model" is not one of the available options.',
            $configurationValueCollectionResponseTransfer->getErrors()[0]->getMessage(),
        );
        $this->assertSame(static::STORED_MODEL, $this->findStoredValue(static::KEY_SELECT_MODEL));
    }

    public function testGivenASelectSettingWithASchemaConstraintWhenSaveConfigurationValuesWithAValueThatIsNotOneOfTheOptionsThenTheValueIsRejected(): void
    {
        // Arrange
        $facade = $this->createFacade();

        // Act
        $configurationValueCollectionResponseTransfer = $facade->saveConfigurationValues(
            $this->createSingleValueRequest(static::KEY_REQUIRED_SELECT_MODEL, 'unsupported-model'),
        );

        // Assert
        $this->assertFalse($configurationValueCollectionResponseTransfer->getIsSuccess());
        $this->assertCount(1, $configurationValueCollectionResponseTransfer->getErrors());
        $this->assertSame(
            'The value "unsupported-model" is not one of the available options.',
            $configurationValueCollectionResponseTransfer->getErrors()[0]->getMessage(),
        );
        $this->assertNull($this->findStoredValue(static::KEY_REQUIRED_SELECT_MODEL));
    }

    public function testSaveConfigurationValuesRejectsAnEmptySelectValue(): void
    {
        // Arrange
        $facade = $this->createFacade();

        // Act
        $configurationValueCollectionResponseTransfer = $facade->saveConfigurationValues(
            $this->createSingleValueRequest(static::KEY_SELECT_MODEL, ''),
        );

        // Assert
        $this->assertFalse($configurationValueCollectionResponseTransfer->getIsSuccess());
        $this->assertNull($this->findStoredValue(static::KEY_SELECT_MODEL));
    }

    public function testSaveConfigurationValuesRejectsARadioValueThatIsNotOneOfTheOptions(): void
    {
        // Arrange
        $facade = $this->createFacade();

        // Act
        $configurationValueCollectionResponseTransfer = $facade->saveConfigurationValues(
            $this->createSingleValueRequest(static::KEY_RADIO_PROVIDER, 'unsupported-provider'),
        );

        // Assert
        $this->assertFalse($configurationValueCollectionResponseTransfer->getIsSuccess());
        $this->assertSame(static::KEY_RADIO_PROVIDER, $configurationValueCollectionResponseTransfer->getErrors()[0]->getSettingKey());
        $this->assertNull($this->findStoredValue(static::KEY_RADIO_PROVIDER));
    }

    public function testSaveConfigurationValuesPersistsARadioValueThatIsOneOfTheOptions(): void
    {
        // Arrange
        $facade = $this->createFacade();

        // Act
        $configurationValueCollectionResponseTransfer = $facade->saveConfigurationValues(
            $this->createSingleValueRequest(static::KEY_RADIO_PROVIDER, 'anthropic'),
        );

        // Assert
        $this->assertTrue($configurationValueCollectionResponseTransfer->getIsSuccess());
        $this->assertSame('anthropic', $this->findStoredValue(static::KEY_RADIO_PROVIDER));
    }

    public function testSaveConfigurationValuesProcessesDeletions(): void
    {
        // Arrange
        $facade = $this->createFacade();

        $this->createConfigurationValueEntity('catalog:general:display:items_per_page', 'store', '24', 'DE');

        $requestTransfer = (new ConfigurationValueCollectionRequestTransfer())
            ->addDeletionKey(
                (new ConfigurationValueDeletionTransfer())
                    ->setSettingKey('catalog:general:display:items_per_page')
                    ->setScope('store')
                    ->setScopeIdentifier('DE'),
            );

        // Act
        $result = $facade->saveConfigurationValues($requestTransfer);

        // Assert
        $this->assertTrue($result->getIsSuccess());
        $this->assertSame(1, $result->getSavedCount());

        $deletedEntity = SpyConfigurationValueQuery::create()
            ->filterBySettingKey('catalog:general:display:items_per_page')
            ->filterByScope('store')
            ->filterByScopeIdentifier('DE')
            ->findOne();

        $this->assertNull($deletedEntity);
    }

    public function testSaveConfigurationValuesSanitizesXssForSettingWithSanitizeXssOption(): void
    {
        // Arrange — use real service so the real Symfony HtmlSanitizer adapter runs
        $facade = $this->createFacade($this->tester->getLocator()->utilSanitizeXss()->service());

        $requestTransfer = (new ConfigurationValueCollectionRequestTransfer())
            ->addConfigurationValue(
                (new ConfigurationValueTransfer())
                    ->setSettingKey('catalog:general:display:description')
                    ->setScope('global')
                    ->setValue('<script>alert(1)</script><strong>Hello</strong>'),
            );

        // Act
        $result = $facade->saveConfigurationValues($requestTransfer);

        // Assert
        $this->assertTrue($result->getIsSuccess());
        $this->assertSame(1, $result->getSavedCount());

        $savedEntity = SpyConfigurationValueQuery::create()
            ->filterBySettingKey('catalog:general:display:description')
            ->filterByScope('global')
            ->findOne();

        $this->assertNotNull($savedEntity);
        $this->assertStringNotContainsString('<script>', (string)$savedEntity->getValue());
        $this->assertStringContainsString('<strong>Hello</strong>', (string)$savedEntity->getValue());
    }

    public function testSaveConfigurationValuesDoesNotSanitizeSettingWithoutSanitizeXssOption(): void
    {
        // Arrange
        $serviceMock = $this->createMock(UtilSanitizeXssServiceInterface::class);
        $serviceMock->expects($this->never())->method('sanitize');

        $facade = $this->createFacade($serviceMock);

        $requestTransfer = (new ConfigurationValueCollectionRequestTransfer())
            ->addConfigurationValue(
                (new ConfigurationValueTransfer())
                    ->setSettingKey('catalog:general:display:items_per_page')
                    ->setScope('global')
                    ->setValue('24'),
            );

        // Act
        $result = $facade->saveConfigurationValues($requestTransfer);

        // Assert
        $this->assertTrue($result->getIsSuccess());
        $this->assertSame(1, $result->getSavedCount());
    }

    public function testSaveConfigurationValuesHandlesEmptyRequest(): void
    {
        // Arrange
        $facade = $this->createFacade();
        $requestTransfer = new ConfigurationValueCollectionRequestTransfer();

        // Act
        $result = $facade->saveConfigurationValues($requestTransfer);

        // Assert
        $this->assertTrue($result->getIsSuccess());
        $this->assertSame(0, $result->getSavedCount());
    }

    public function testSaveConfigurationValuesSkipsValidationForUnknownSetting(): void
    {
        // Arrange
        $facade = $this->createFacade();

        $requestTransfer = (new ConfigurationValueCollectionRequestTransfer())
            ->addConfigurationValue(
                (new ConfigurationValueTransfer())
                    ->setSettingKey('unknown:feature:group:setting')
                    ->setScope('global')
                    ->setValue('any-value'),
            );

        // Act
        $result = $facade->saveConfigurationValues($requestTransfer);

        // Assert
        $this->assertTrue($result->getIsSuccess());
        $this->assertSame(1, $result->getSavedCount());

        $savedEntity = SpyConfigurationValueQuery::create()
            ->filterBySettingKey('unknown:feature:group:setting')
            ->filterByScope('global')
            ->findOne();

        $this->assertNotNull($savedEntity);
        $this->assertSame('any-value', $savedEntity->getValue());
    }

    /**
     * @param array<\Spryker\Zed\ConfigurationExtension\Dependency\Plugin\ConfigurationValuePostSavePluginInterface> $postSavePlugins
     */
    protected function createFacade(
        ?UtilSanitizeXssServiceInterface $sanitizeXssService = null,
        array $postSavePlugins = [],
        bool $isCacheEnabled = false,
    ): ConfigurationFacade {
        $schemaFilePath = __DIR__ . '/../_data/test-schema.php';

        $configMock = $this->createMock(ConfigurationConfig::class);
        $configMock->method('getMergedSchemaFilePath')->willReturn($schemaFilePath);
        $configMock->method('getCoreConfigSchemaPattens')->willReturn([]);
        $configMock->method('getProjectConfigSchemaPattens')->willReturn([]);
        $configMock->method('getSharedModuleConfig')->willReturn($this->createSharedConfigMock($schemaFilePath));
        $configMock->method('isCacheEnabled')->willReturn($isCacheEnabled);

        $factory = new ConfigurationBusinessFactory();
        $factory->setConfig($configMock);

        $this->tester->setDependency(ConfigurationDependencyProvider::PLUGINS_CONFIGURATION_VALUE_PRE_SAVE, []);
        $this->tester->setDependency(ConfigurationDependencyProvider::PLUGINS_CONFIGURATION_VALUE_POST_SAVE, $postSavePlugins);
        $this->tester->setDependency(ConfigurationDependencyProvider::SERVICE_UTIL_ENCRYPTION, $this->createMock(UtilEncryptionServiceInterface::class));
        $this->tester->setDependency(ConfigurationDependencyProvider::SERVICE_UTIL_SANITIZE_XSS, $sanitizeXssService ?? $this->createDefaultSanitizeXssServiceMock());

        $facade = $this->tester->getFacade();
        $facade->setFactory($factory);

        return $facade;
    }

    protected function createDefaultSanitizeXssServiceMock(): UtilSanitizeXssServiceInterface
    {
        return $this->createMock(UtilSanitizeXssServiceInterface::class);
    }

    protected function createSharedConfigMock(string $schemaFilePath): SprykerConfigurationConfig
    {
        $sharedConfigMock = $this->createMock(SprykerConfigurationConfig::class);
        $sharedConfigMock->method('getMergedSchemaFilePath')->willReturn($schemaFilePath);
        $sharedConfigMock->method('getSettingsMapFilePath')->willReturn(__DIR__ . '/../_data/test-settings-map.php');

        return $sharedConfigMock;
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

    protected function createSingleValueRequest(string $settingKey, string $value): ConfigurationValueCollectionRequestTransfer
    {
        return (new ConfigurationValueCollectionRequestTransfer())
            ->addConfigurationValue(
                (new ConfigurationValueTransfer())
                    ->setSettingKey($settingKey)
                    ->setScope(static::SCOPE_GLOBAL)
                    ->setValue($value),
            );
    }

    protected function clearStaticCaches(): void
    {
        (new ReflectionProperty(AbstractConfigurationValueResolver::class, 'settingCache'))->setValue(null, null);
        (new ReflectionProperty(AbstractConfigurationValueResolver::class, 'resolvedValueCache'))->setValue(null, []);
        (new ConfigurationCacheManager())->clearAll();
    }

    protected function createItemsPerPageValueRequest(): ConfigurationValueRequestTransfer
    {
        return (new ConfigurationValueRequestTransfer())->setKey(static::KEY_ITEMS_PER_PAGE);
    }

    protected function findStoredValue(string $settingKey): ?string
    {
        return SpyConfigurationValueQuery::create()
            ->filterBySettingKey($settingKey)
            ->filterByScope(static::SCOPE_GLOBAL)
            ->findOne()
            ?->getValue();
    }
}
