<?php
/**
 * DB Dump plugin for Craft CMS
 *
 * @link      https://helloswish.com
 * @copyright Copyright (c) 2019-2026 Swish Digital
 */

namespace helloswish\dbdump\models;

use Craft;
use craft\base\Model;
use craft\models\Volume;
use craft\validators\HandleValidator;

/**
 * Plugin settings model.
 *
 * @property-read Volume|null $volume
 * @property-read array $volumeOptions
 *
 * @author Swish Digital
 * @since 3.0.0
 */
class Settings extends Model
{
    // Public Properties
    // =========================================================================

    /**
     * Secret key required for anonymous web backup requests.
     *
     * @var string
     * @since 3.0.0
     */
    public string $key = '';

    /**
     * Maximum number of `.sql` backups to retain in the volume.
     *
     * Null or empty means unlimited.
     *
     * @var int|string|null
     * @since 3.0.0
     */
    public int|string|null $revisions = null;

    /**
     * Volume handle where backups are stored.
     *
     * Legacy installs may briefly still hold a numeric volume ID until the
     * settings migration (or next save) normalizes it to a handle.
     *
     * @var string|int|null
     * @since 3.0.0
     */
    public string|int|null $source = null;

    // Public Methods
    // =========================================================================

    /**
     * @inheritdoc
     */
    public function defineRules(): array
    {
        $rules = parent::defineRules();

        $rules[] = [['key'], 'required'];
        $rules[] = [['key'], 'string', 'min' => 8];
        $rules[] = [['source'], 'required'];
        $rules[] = [
            ['source'],
            'string',
            'when' => fn(self $model) => !is_numeric($model->source),
        ];
        $rules[] = [
            ['source'],
            HandleValidator::class,
            'when' => fn(self $model) => is_string($model->source) && $model->source !== '' && !is_numeric($model->source),
        ];
        $rules[] = [
            ['source'],
            function(string $attribute): void {
                if ($this->getVolume() === null && $this->$attribute !== null && $this->$attribute !== '') {
                    $this->addError($attribute, Craft::t('db-dump', 'Select a valid asset volume.'));
                }
            },
        ];
        $rules[] = [['revisions'], 'number', 'integerOnly' => true, 'min' => 1, 'skipOnEmpty' => true];

        return $rules;
    }

    /**
     * Returns the configured backup volume, resolving handle or legacy ID.
     *
     * @return Volume|null
     *
     * @author Swish Digital
     * @since 6.0.0
     */
    public function getVolume(): ?Volume
    {
        if ($this->source === null || $this->source === '') {
            return null;
        }

        $volumes = Craft::$app->getVolumes();

        if (is_numeric($this->source)) {
            return $volumes->getVolumeById((int)$this->source);
        }

        return $volumes->getVolumeByHandle((string)$this->source);
    }

    /**
     * Returns select-field options for the backup volume setting.
     *
     * @return array<int, array{label: string, value: string}>
     *
     * @author Swish Digital
     * @since 6.0.0
     */
    public function getVolumeOptions(): array
    {
        $options = [
            [
                'label' => Craft::t('db-dump', 'Select a volume'),
                'value' => '',
            ],
        ];

        foreach (Craft::$app->getVolumes()->getAllVolumes() as $volume) {
            $options[] = [
                'label' => $volume->name,
                'value' => $volume->handle,
            ];
        }

        return $options;
    }

    /**
     * Returns the revisions limit as an int, or null when unlimited.
     *
     * @return int|null
     *
     * @author Swish Digital
     * @since 6.0.0
     */
    public function getRevisionsLimit(): ?int
    {
        if ($this->revisions === null || $this->revisions === '') {
            return null;
        }

        return (int)$this->revisions;
    }

    /**
     * Whether `$source` is still a legacy numeric volume ID.
     *
     * @return bool
     *
     * @author Swish Digital
     * @since 6.0.0
     */
    public function hasLegacySourceId(): bool
    {
        return $this->source !== null && $this->source !== '' && is_numeric($this->source);
    }

    /**
     * Normalizes a legacy numeric volume ID to a handle when possible.
     *
     * @return bool whether the source value changed
     *
     * @author Swish Digital
     * @since 6.0.0
     */
    public function normalizeSourceToHandle(): bool
    {
        if (!$this->hasLegacySourceId()) {
            return false;
        }

        $volume = Craft::$app->getVolumes()->getVolumeById((int)$this->source);
        if ($volume === null) {
            return false;
        }

        $this->source = $volume->handle;

        return true;
    }
}
