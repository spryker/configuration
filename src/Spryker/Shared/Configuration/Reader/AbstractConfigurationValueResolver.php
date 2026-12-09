<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Shared\Configuration\Reader;

use Generated\Shared\Transfer\ConfigurationSettingTransfer;
use Generated\Shared\Transfer\ConfigurationValueRequestTransfer;
use Spryker\Shared\Configuration\ConfigurationConfig;
use Spryker\Shared\Configuration\ConfigurationConstants;
use Spryker\Shared\Configuration\ConfigurationSchemaConstants;
use Spryker\Shared\Configuration\Encryptor\ConfigurationValueEncryptorInterface;
use Spryker\Shared\Configuration\Schema\ConfigurationSchemaReaderInterface;
use Spryker\Shared\Log\LoggerTrait;

abstract class AbstractConfigurationValueResolver implements ConfigurationValueResolverInterface
{
    use LoggerTrait;

    protected const string LOG_MESSAGE_DECRYPTION_FAILED = 'The stored value of the secret configuration setting "%s" cannot be decrypted. The value is not encrypted or was encrypted with a different key. Run "configuration:sync" where the database is reachable, or save the value again.';

    /**
     * @var array<string, array<string, mixed>>|null
     */
    protected static ?array $settingCache = null;

    /**
     * @var array<string, mixed>
     */
    protected static array $resolvedValueCache = [];

    public function __construct(
        protected ConfigurationConfig $sharedConfig,
        protected ConfigurationSchemaReaderInterface $schemaReader,
        protected ConfigurationValueEncryptorInterface $encryptor,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function getConfigurationValue(ConfigurationValueRequestTransfer $configurationValueRequestTransfer): mixed
    {
        return $this->resolveConfigurationValueForKey($configurationValueRequestTransfer);
    }

    /**
     * @return array<string, mixed>
     */
    public function getConfigurationValues(ConfigurationValueRequestTransfer $configurationValueRequestTransfer): array
    {
        $prefix = $configurationValueRequestTransfer->getKeyOrFail();
        $scopes = (array)$configurationValueRequestTransfer->getScopes();

        if (static::$settingCache === null) {
            static::$settingCache = $this->schemaReader->getSettingsMap();
        }

        $prefixWithSeparator = $prefix . ConfigurationConstants::STORAGE_KEY_SEPARATOR;
        $configurationValues = [];

        foreach (array_keys(static::$settingCache) as $settingKey) {
            if (!str_starts_with($settingKey, $prefixWithSeparator)) {
                continue;
            }

            $configurationValueRequestTransfer = (new ConfigurationValueRequestTransfer())->setKey($settingKey);

            foreach ($scopes as $scope) {
                $configurationValueRequestTransfer->addScope($scope);
            }

            $relativeKey = substr($settingKey, strlen($prefixWithSeparator));
            $configurationValues[$relativeKey] = $this->resolveConfigurationValueForKey($configurationValueRequestTransfer);
        }

        return $configurationValues;
    }

    protected function resolveConfigurationValueForKey(ConfigurationValueRequestTransfer $configurationValueRequestTransfer): mixed
    {
        $key = $configurationValueRequestTransfer->getKeyOrFail();
        $scopeContextTransfers = (array)$configurationValueRequestTransfer->getScopes();
        $scopeContextMapping = $this->mapScopeContextTransfers($scopeContextTransfers);
        $scopeHashedKey = $key . '|' . implode('|', $scopeContextMapping);

        if ($this->isResolvedValueCacheEnabled() && isset(static::$resolvedValueCache[$scopeHashedKey])) {
            return static::$resolvedValueCache[$scopeHashedKey];
        }

        $resolvedValue = $this->resolveUncachedConfigurationValue($key, $scopeContextTransfers, $scopeContextMapping);

        if ($this->isResolvedValueCacheEnabled()) {
            static::$resolvedValueCache[$scopeHashedKey] = $resolvedValue;
        }

        return $resolvedValue;
    }

    protected function isResolvedValueCacheEnabled(): bool
    {
        return true;
    }

    /**
     * @param array<\Generated\Shared\Transfer\ConfigurationScopeTransfer> $scopeContextTransfers
     * @param array<string, string|null> $scopeContextMapping
     */
    protected function resolveUncachedConfigurationValue(string $key, array $scopeContextTransfers, array $scopeContextMapping): mixed
    {
        $setting = $this->findConfigurationSetting($key);

        if (!$setting) {
            return null;
        }

        $highestScope = $this->findHighestScope($scopeContextMapping);

        if (!$scopeContextTransfers) {
            return $this->formatValue($this->fetchRawValue($key, $highestScope) ?? $setting->getDefaultValue(), $setting);
        }

        $value = $this->findValueWithHierarchy($key, $scopeContextMapping, $highestScope) ?? $setting->getDefaultValue();

        return $this->formatValue($value, $setting);
    }

    /**
     * Fetches the raw stored value for the given key, scope, and optional scope identifier.
     * Returns null when no value exists at this scope level.
     */
    abstract protected function fetchRawValue(string $key, string $scope, ?string $scopeIdentifier = null): ?string;

    protected function findConfigurationSetting(string $key): ?ConfigurationSettingTransfer
    {
        if (static::$settingCache === null) {
            static::$settingCache = $this->schemaReader->getSettingsMap();
        }

        if (!isset(static::$settingCache[$key])) {
            return null;
        }

        $entry = static::$settingCache[$key];

        return (new ConfigurationSettingTransfer())
            ->setKey($key)
            ->setType($entry[ConfigurationSchemaConstants::SCHEMA_KEY_TYPE])
            ->setDefaultValue($entry[ConfigurationSchemaConstants::SCHEMA_KEY_DEFAULT_VALUE] ?? null)
            ->setIsSecret($entry[ConfigurationSchemaConstants::SCHEMA_KEY_SECRET] ?? false)
            ->setIsStorefront($entry[ConfigurationSchemaConstants::SCHEMA_KEY_STOREFRONT] ?? false)
            ->setScopes($entry[ConfigurationSchemaConstants::SCHEMA_KEY_SCOPES] ?? [])
            ->setConstraints($entry[ConfigurationSchemaConstants::SCHEMA_KEY_CONSTRAINTS] ?? [])
            ->setSanitizeXss($entry[ConfigurationSchemaConstants::SCHEMA_KEY_SANITIZE_XSS] ?? []);
    }

    /**
     * @param array<string, string|null> $scopeContextMapping
     */
    protected function findValueWithHierarchy(string $key, array $scopeContextMapping, string $scope): ?string
    {
        $scopeIdentifier = $scopeContextMapping[$scope] ?? null;
        $value = $this->fetchRawValue($key, $scope, $scopeIdentifier);

        if ($value !== null) {
            return $value;
        }

        $parentScope = $this->getParentScope($scope);

        if ($parentScope === null) {
            return null;
        }

        return $this->findValueWithHierarchy($key, $scopeContextMapping, $parentScope);
    }

    protected function getParentScope(string $scope): ?string
    {
        return $this->sharedConfig->getScopeHierarchy()[$scope] ?? null;
    }

    /**
     * @param array<string, string|null> $scopeContext
     */
    protected function findHighestScope(array $scopeContext): string
    {
        $hierarchyKeys = $this->getHierarchyKeys($this->sharedConfig->getScopeHierarchy());

        foreach ($hierarchyKeys as $scope) {
            if ($scopeContext && isset($scopeContext[$scope])) {
                return $scope;
            }
        }

        return ConfigurationConstants::SCOPE_GLOBAL;
    }

    /**
     * @param array<string, string|null> $hierarchy
     *
     * @return array<string>
     */
    protected function getHierarchyKeys(array $hierarchy): array
    {
        $result = [];
        $current = null;

        while (($key = array_search($current, $hierarchy, true)) !== false) {
            array_unshift($result, $key);
            $current = $key;
        }

        return $result;
    }

    /**
     * @param array<\Generated\Shared\Transfer\ConfigurationScopeTransfer> $scopeContextTransfers
     *
     * @return array<string, string|null>
     */
    protected function mapScopeContextTransfers(array $scopeContextTransfers): array
    {
        $mapping = [];

        foreach ($scopeContextTransfers as $scopeContextTransfer) {
            $mapping[$scopeContextTransfer->getKey()] = $scopeContextTransfer->getIdentifier();
        }

        return $mapping;
    }

    protected function formatValue(mixed $value, ConfigurationSettingTransfer $settingTransfer): mixed
    {
        if ($settingTransfer->getType() === ConfigurationSchemaConstants::VALUE_TYPE_BOOLEAN && $value === ConfigurationSchemaConstants::BOOLEAN_STRING_FALSE) {
            return false;
        }

        return $value;
    }

    protected function decryptIfSecret(string $key, ?string $value): ?string
    {
        if ($value === null || $value === '') {
            return $value;
        }

        $setting = $this->findConfigurationSetting($key);

        if ($setting === null || !$setting->getIsSecret()) {
            return $value;
        }

        $decryptedValue = $this->encryptor->decrypt($value);

        if ($decryptedValue === '') {
            $this->getLogger()->warning(sprintf(static::LOG_MESSAGE_DECRYPTION_FAILED, $key));
        }

        return $decryptedValue;
    }
}
