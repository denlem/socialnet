<?php
declare(strict_types = 1);

namespace App\Messaging\Producer;

use OldSound\RabbitMqBundle\RabbitMq\Producer;

/**
 * BaseProducer
 */
class BaseProducer extends Producer
{
    /**
     * Publishes the message and merges additional properties with basic properties
     *
     * @param string     $msgBody
     * @param null       $routingKey
     * @param array      $additionalProperties
     * @param array|null $headers
     */
    public function publish($msgBody, $routingKey = null, $additionalProperties = [], array $headers = null)
    {
        // TODO: актуализировать условие после настройки phpUnit
//        if ($this->isForbiddenPublishingToQueue()) {
//            return;
//        }

        parent::publish($msgBody, $routingKey, $additionalProperties, $headers);
    }

    /**
     * Запрещает отправку сообщений в очередь RabbitMQ,
     *  если определяются константы PHPUnit, что характерно для инеграционных тестов
     *  а также если это 'dev', 'test' и др. не 'prod' и не 'stage' окружение, что характено для интеграционных тестов
     *  Проблемный момент в том что интегр. тесты и локальный проект висят на dev окружении, потому отправка уведомлений
     *  в локальном проекте работать не будет и вызов этого метода надо убирать для тестирования отправки
     *
     * @return bool
     */
    public function isForbiddenPublishingToQueue(): bool
    {
        return \defined('PHPUNIT_COMPOSER_INSTALL')
            || \defined('__PHPUNIT_PHAR__')
            || \in_array(\getenv('APP_ENV'), ['dev', 'test']);
    }
}
