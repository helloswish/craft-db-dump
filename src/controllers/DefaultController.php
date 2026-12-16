<?php
/**
 * DB Dump plugin for Craft CMS
 *
 * @link      https://helloswish.com
 * @copyright Copyright (c) 2019-2026 Swish Digital
 */

namespace helloswish\dbdump\controllers;

use Craft;
use craft\web\Controller;
use helloswish\dbdump\DbDump;
use yii\web\Response;

/**
 * Handles anonymous web backup requests.
 *
 * @author Swish Digital
 * @since 3.0.0
 */
class DefaultController extends Controller
{
    // Protected Properties
    // =========================================================================

    /**
     * @inheritdoc
     */
    protected array|bool|int $allowAnonymous = self::ALLOW_ANONYMOUS_LIVE;

    // Public Methods
    // =========================================================================

    /**
     * Runs a backup when a valid key is provided.
     *
     * Example: `actions/db-dump?key=…`
     *
     * @return Response
     *
     * @author Swish Digital
     * @since 3.0.0
     */
    public function actionIndex(): Response
    {
        $key = Craft::$app->getRequest()->getParam('key');
        $key = is_string($key) ? $key : null;

        $result = DbDump::$plugin->getBackup()->run($key, true);

        $status = $result->success ? 200 : 400;
        $payload = [
            'success' => $result->success,
            'message' => $result->message,
            'filename' => $result->filename,
            'pruned' => $result->pruned,
        ];

        if (Craft::$app->getRequest()->getAcceptsJson() || Craft::$app->getRequest()->getIsAjax()) {
            return $this->asJson($payload)->setStatusCode($status);
        }

        $response = Craft::$app->getResponse();
        $response->format = Response::FORMAT_RAW;
        $response->data = $result->message;
        $response->setStatusCode($status);

        return $response;
    }
}
