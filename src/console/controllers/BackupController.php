<?php
/**
 * DB Dump plugin for Craft CMS
 *
 * @link      https://helloswish.com
 * @copyright Copyright (c) 2019-2026 Swish Digital
 */

namespace helloswish\dbdump\console\controllers;

use craft\console\Controller;
use helloswish\dbdump\DbDump;
use yii\console\ExitCode;

/**
 * Runs database backups from the CLI.
 *
 * @author Swish Digital
 * @since 4.1.0
 */
class BackupController extends Controller
{
    // Public Methods
    // =========================================================================

    /**
     * Backs up the database into the configured asset volume.
     *
     * @return int
     *
     * @author Swish Digital
     * @since 4.1.0
     */
    public function actionIndex(): int
    {
        $this->stdout("Running DB Dump backup…\n");

        $result = DbDump::$plugin->getBackup()->run(null, false);

        if (!$result->success) {
            $this->stderr($result->message . "\n");

            return ExitCode::UNSPECIFIED_ERROR;
        }

        $this->stdout($result->message . "\n");

        return ExitCode::OK;
    }
}
