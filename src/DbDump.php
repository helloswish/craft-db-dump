<?php
/**
 * DB Dump plugin for Craft CMS
 *
 * @link      https://helloswish.com
 * @copyright Copyright (c) 2019-2026 Swish Digital
 */

namespace helloswish\dbdump;

use Craft;
use craft\base\Model;
use craft\base\Plugin;
use craft\helpers\App;
use helloswish\dbdump\models\Settings;
use helloswish\dbdump\services\Backup;

/**
 * DB Dump plugin
 *
 * @property-read Backup $backup
 * @property-read Settings $settings
 *
 * @method Settings getSettings()
 *
 * @author Swish Digital
 * @since 3.0.0
 */
class DbDump extends Plugin
{
    // Static Properties
    // =========================================================================

    /**
     * @var DbDump
     */
    public static DbDump $plugin;

    // Public Properties
    // =========================================================================

    /**
     * @inheritdoc
     */
    public string $schemaVersion = '6.0.0';

    /**
     * @inheritdoc
     */
    public bool $hasCpSettings = true;

    // Public Methods
    // =========================================================================

    /**
     * @inheritdoc
     */
    public function init(): void
    {
        parent::init();
        self::$plugin = $this;

        if (Craft::$app->getRequest()->getIsConsoleRequest()) {
            $this->controllerNamespace = 'helloswish\\dbdump\\console\\controllers';
        }

        $this->setComponents([
            'backup' => Backup::class,
        ]);

        Craft::info(
            Craft::t('db-dump', '{name} plugin loaded', ['name' => $this->name]),
            __METHOD__
        );
    }

    /**
     * Returns the backup service.
     *
     * @return Backup
     *
     * @author Swish Digital
     * @since 6.0.0
     */
    public function getBackup(): Backup
    {
        return $this->get('backup');
    }

    // Protected Methods
    // =========================================================================

    /**
     * @inheritdoc
     */
    protected function createSettingsModel(): ?Model
    {
        return new Settings();
    }

    /**
     * @inheritdoc
     */
    protected function settingsHtml(): ?string
    {
        /** @var Settings $settings */
        $settings = $this->getSettings();

        // Prefer handle in the CP even if project config still has a legacy ID
        $selectedSource = $settings->source;
        if ($settings->hasLegacySourceId()) {
            $volume = $settings->getVolume();
            $selectedSource = $volume?->handle ?? '';
        }

        $exampleKey = $settings->key !== '' ? $settings->key : 'your-secret-key';

        return Craft::$app->getView()->renderTemplate('db-dump/settings', [
            'settings' => $settings,
            'selectedSource' => $selectedSource,
            'volumeOptions' => $settings->getVolumeOptions(),
            'exampleKey' => $exampleKey,
            'backupActionUrl' => $this->_exampleBackupActionUrl($exampleKey),
            'craftMajorVersion' => (int)Craft::$app->getVersion(),
        ]);
    }

    /**
     * @inheritdoc
     */
    public function beforeSaveSettings(): bool
    {
        /** @var Settings $settings */
        $settings = $this->getSettings();
        $settings->normalizeSourceToHandle();

        return parent::beforeSaveSettings();
    }

    // Private Methods
    // =========================================================================

    /**
     * Builds an absolute, env-resolved backup action URL for settings examples.
     *
     * @param string $key
     * @return string
     *
     * @author Swish Digital
     * @since 6.0.0
     */
    private function _exampleBackupActionUrl(string $key): string
    {
        $baseUrl = Craft::$app->getSites()->getPrimarySite()->getBaseUrl();

        // Site base URL may still contain an unparsed `$PRIMARY_SITE_URL` token
        if (is_string($baseUrl) && preg_match('/\$([A-Z_][A-Z0-9_]*)/', $baseUrl, $matches)) {
            $envValue = App::env($matches[1]);
            if (is_string($envValue) && $envValue !== '' && !str_contains($envValue, '$')) {
                $baseUrl = $envValue;
            }
        }

        if (!is_string($baseUrl) || $baseUrl === '' || str_contains($baseUrl, '$')) {
            $baseUrl = App::env('PRIMARY_SITE_URL') ?: App::env('CRAFT_PRIMARY_SITE_URL') ?: '';
        }

        $baseUrl = rtrim((string)$baseUrl, '/');
        if ($baseUrl === '') {
            return '/actions/db-dump?key=' . rawurlencode($key);
        }

        return $baseUrl . '/actions/db-dump?key=' . rawurlencode($key);
    }
}
