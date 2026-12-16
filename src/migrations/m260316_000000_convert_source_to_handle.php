<?php
/**
 * DB Dump plugin for Craft CMS
 *
 * @link      https://helloswish.com
 * @copyright Copyright (c) 2019-2026 Swish Digital
 */

namespace helloswish\dbdump\migrations;

use Craft;
use craft\db\Migration;

/**
 * Converts the backup volume setting from a numeric ID to a volume handle.
 *
 * @author Swish Digital
 * @since 6.0.0
 */
class m260316_000000_convert_source_to_handle extends Migration
{
    // Public Methods
    // =========================================================================

    /**
     * @inheritdoc
     */
    public function safeUp(): bool
    {
        $projectConfig = Craft::$app->getProjectConfig();
        $path = 'plugins.db-dump.settings';
        $settings = $projectConfig->get($path) ?? [];

        if (!is_array($settings)) {
            return true;
        }

        $source = $settings['source'] ?? null;
        if ($source === null || $source === '' || !is_numeric($source)) {
            return true;
        }

        $volume = Craft::$app->getVolumes()->getVolumeById((int)$source);
        if ($volume === null) {
            Craft::warning(
                "DB Dump could not convert volume ID {$source} to a handle; volume not found.",
                __METHOD__
            );

            return true;
        }

        $settings['source'] = $volume->handle;

        $projectConfig->muteEvents = true;
        $projectConfig->set($path, $settings);
        $projectConfig->muteEvents = false;

        return true;
    }

    /**
     * @inheritdoc
     */
    public function safeDown(): bool
    {
        echo "m260316_000000_convert_source_to_handle cannot be reverted.\n";

        return false;
    }
}
