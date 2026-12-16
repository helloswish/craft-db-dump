<?php
/**
 * DB Dump plugin for Craft CMS
 *
 * @link      https://helloswish.com
 * @copyright Copyright (c) 2019-2026 Swish Digital
 */

namespace helloswish\dbdump\services;

use Craft;
use craft\base\Component;
use craft\elements\Asset;
use craft\errors\ElementException;
use craft\helpers\FileHelper;
use helloswish\dbdump\DbDump;
use helloswish\dbdump\models\BackupResult;
use helloswish\dbdump\models\Settings;
use Throwable;
use yii\base\Exception;
use yii\base\InvalidConfigException;

/**
 * Runs database backups and stores them in a configured asset volume.
 *
 * An instance is available via `DbDump::$plugin->getBackup()`.
 *
 * @author Swish Digital
 * @since 6.0.0
 */
class Backup extends Component
{
    // Public Methods
    // =========================================================================

    /**
     * Runs a full backup: dump DB, save into the volume, prune old dumps.
     *
     * @param string|null $key request key for web authentication; ignored when `$authenticate` is false
     * @param bool $authenticate whether to require and verify the settings key
     * @return BackupResult
     * @throws InvalidConfigException
     *
     * @author Swish Digital
     * @since 6.0.0
     */
    public function run(?string $key = null, bool $authenticate = true): BackupResult
    {
        /** @var Settings $settings */
        $settings = DbDump::$plugin->getSettings();

        if ($authenticate) {
            $authError = $this->_authenticate($key, $settings);
            if ($authError !== null) {
                Craft::error($authError, __METHOD__);

                return BackupResult::failure($authError);
            }
        }

        $volume = $settings->getVolume();
        if ($volume === null) {
            $message = Craft::t('db-dump', 'No backup volume is configured.');
            Craft::error($message, __METHOD__);

            return BackupResult::failure($message);
        }

        $folder = Craft::$app->getAssets()->getRootFolderByVolumeId($volume->id);
        if ($folder === null) {
            $message = Craft::t('db-dump', 'Unable to access the backup volume root folder.');
            Craft::error($message, __METHOD__);

            return BackupResult::failure($message);
        }

        try {
            $backupPath = Craft::$app->getDb()->backup();
        } catch (Throwable $e) {
            Craft::error('Database backup failed: ' . $e->getMessage(), __METHOD__);

            return BackupResult::failure(Craft::t('db-dump', 'Database backup failed.'));
        }

        if (!is_string($backupPath) || $backupPath === '' || !is_file($backupPath)) {
            $message = Craft::t('db-dump', 'Database backup failed.');
            Craft::error($message, __METHOD__);

            return BackupResult::failure($message);
        }

        $filename = basename($backupPath);
        $tempPath = null;

        try {
            $tempPath = $this->_copyToTemp($backupPath, $filename);
            @unlink($backupPath);

            $asset = new Asset();
            $asset->tempFilePath = $tempPath;
            $asset->filename = $filename;
            $asset->newFolderId = $folder->id;
            $asset->volumeId = $volume->id;
            $asset->avoidFilenameConflicts = true;
            $asset->setScenario(Asset::SCENARIO_CREATE);

            if (!Craft::$app->getElements()->saveElement($asset)) {
                $errors = implode(' ', $asset->getErrorSummary(true));
                $message = Craft::t('db-dump', 'Could not save the backup asset: {errors}', [
                    'errors' => $errors !== '' ? $errors : Craft::t('db-dump', 'Unknown error.'),
                ]);
                Craft::error($message, __METHOD__);

                return BackupResult::failure($message);
            }
        } catch (Throwable $e) {
            if ($tempPath !== null && is_file($tempPath)) {
                @unlink($tempPath);
            }
            if (is_file($backupPath)) {
                @unlink($backupPath);
            }

            Craft::error('Could not store backup asset: ' . $e->getMessage(), __METHOD__);

            return BackupResult::failure(Craft::t('db-dump', 'Could not save the backup asset.'));
        }

        $pruned = $this->_pruneOldBackups($folder->id, $settings->getRevisionsLimit());

        $message = Craft::t('db-dump', 'Backup saved as {filename}. Removed {count} old backup(s).', [
            'filename' => $filename,
            'count' => $pruned,
        ]);
        Craft::info($message, __METHOD__);

        return BackupResult::success($filename, $pruned, $message);
    }

    // Private Methods
    // =========================================================================

    /**
     * Verifies the request key against plugin settings.
     *
     * @param string|null $key
     * @param Settings $settings
     * @return string|null error message, or null when authenticated
     *
     * @author Swish Digital
     * @since 6.0.0
     */
    private function _authenticate(?string $key, Settings $settings): ?string
    {
        $configuredKey = (string)$settings->key;

        if ($configuredKey === '') {
            return Craft::t('db-dump', 'DB Dump key is not configured.');
        }

        if ($key === null || $key === '' || !hash_equals($configuredKey, $key)) {
            return Craft::t('db-dump', 'Unauthorized key.');
        }

        return null;
    }

    /**
     * Copies the Craft backup file into a temp path for asset creation.
     *
     * @param string $backupPath
     * @param string $filename
     * @return string temp file path
     * @throws Exception
     *
     * @author Swish Digital
     * @since 6.0.0
     */
    private function _copyToTemp(string $backupPath, string $filename): string
    {
        $tempDir = Craft::$app->getPath()->getTempPath();
        FileHelper::createDirectory($tempDir);

        $tempPath = $tempDir . DIRECTORY_SEPARATOR . uniqid('db-dump-', true) . '-' . $filename;

        if (!@copy($backupPath, $tempPath)) {
            throw new Exception("Could not copy backup to temp path: {$tempPath}");
        }

        return $tempPath;
    }

    /**
     * Deletes older `.sql` assets in the folder beyond the revisions limit.
     *
     * @param int $folderId
     * @param int|null $revisions
     * @return int number of assets deleted
     * @throws Throwable
     *
     * @author Swish Digital
     * @since 6.0.0
     */
    private function _pruneOldBackups(int $folderId, ?int $revisions): int
    {
        if ($revisions === null || $revisions < 1) {
            return 0;
        }

        $assets = Asset::find()
            ->folderId($folderId)
            ->filename('*.sql')
            ->orderBy(['dateCreated' => SORT_DESC])
            ->ids();

        if (count($assets) <= $revisions) {
            return 0;
        }

        $toDelete = array_slice($assets, $revisions);
        $deleted = 0;

        foreach ($toDelete as $assetId) {
            try {
                if (Craft::$app->getElements()->deleteElementById($assetId)) {
                    $deleted++;
                }
            } catch (ElementException $e) {
                Craft::warning("Could not delete old backup asset {$assetId}: " . $e->getMessage(), __METHOD__);
            }
        }

        return $deleted;
    }
}
