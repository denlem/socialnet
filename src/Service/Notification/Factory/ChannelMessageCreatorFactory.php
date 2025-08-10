<?php
declare(strict_types = 1);

namespace App\Service\Notification\Factory;

use Entity\Channel;
use App\Exception\Notification\ChannelMessageCreatorException;
use App\Service\Notification\ChannelMessageCreators\AbstractMessageCreator;
use App\Service\Notification\ChannelMessageCreators\EmailMessageCreator;
use App\Service\Notification\ChannelMessageCreators\TelegramMessageCreator;
use App\Service\Notification\ChannelMessageCreators\WebSiteNotificationMessageCreator;

/**
 * ChannelMessageCreatorFactory
 */
class ChannelMessageCreatorFactory
{
    private TelegramMessageCreator            $telegramMessageCreator;

    private EmailMessageCreator               $emailMessageCreator;

    private WebSiteNotificationMessageCreator $webSiteNotificationMessageCreator;

    public function __construct(
        TelegramMessageCreator $telegramMessageCreator,
        EmailMessageCreator $emailMessageCreator,
        WebSiteNotificationMessageCreator $webSiteNotificationMessageCreator
    ) {
        $this->telegramMessageCreator            = $telegramMessageCreator;
        $this->emailMessageCreator               = $emailMessageCreator;
        $this->webSiteNotificationMessageCreator = $webSiteNotificationMessageCreator;
    }

    /**
     * @throws ChannelMessageCreatorException
     */
    public function getChannelMessageCreator(
        int $notificationChannel
    ): AbstractMessageCreator {
        switch ($notificationChannel) {
            case Channel::TELEGRAM_NOTIFICATION:
                return $this->telegramMessageCreator;
            case Channel::EMAIL_NOTIFICATION:
                return $this->emailMessageCreator;
            case Channel::WEB_SITE_NOTIFICATION:
                return $this->webSiteNotificationMessageCreator;
            default:
                throw new ChannelMessageCreatorException('Не найден ChannelMessageCreator');
        }
    }
}
