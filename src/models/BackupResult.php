<?php
/**
 * DB Dump plugin for Craft CMS
 *
 * @link      https://helloswish.com
 * @copyright Copyright (c) 2019-2026 Swish Digital
 */

namespace helloswish\dbdump\models;

/**
 * Result of a backup run.
 *
 * @author Swish Digital
 * @since 6.0.0
 */
class BackupResult
{
    // Public Properties
    // =========================================================================

    /**
     * @var string|null Filename of the asset saved into the volume.
     * @since 6.0.0
     */
    public ?string $filename = null;

    /**
     * @var string Human-readable message.
     * @since 6.0.0
     */
    public string $message = '';

    /**
     * @var int Number of old backup assets deleted during pruning.
     * @since 6.0.0
     */
    public int $pruned = 0;

    /**
     * @var bool Whether the backup completed successfully.
     * @since 6.0.0
     */
    public bool $success = false;

    // Public Methods
    // =========================================================================

    /**
     * Creates a successful result.
     *
     * @param string $filename
     * @param int $pruned
     * @param string $message
     * @return self
     *
     * @author Swish Digital
     * @since 6.0.0
     */
    public static function success(string $filename, int $pruned, string $message): self
    {
        $result = new self();
        $result->success = true;
        $result->filename = $filename;
        $result->pruned = $pruned;
        $result->message = $message;

        return $result;
    }

    /**
     * Creates a failed result.
     *
     * @param string $message
     * @return self
     *
     * @author Swish Digital
     * @since 6.0.0
     */
    public static function failure(string $message): self
    {
        $result = new self();
        $result->success = false;
        $result->message = $message;

        return $result;
    }
}
