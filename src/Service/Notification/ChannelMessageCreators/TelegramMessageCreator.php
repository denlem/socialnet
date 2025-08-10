<?php
declare(strict_types = 1);

namespace App\Service\Notification\ChannelMessageCreators;

use App\Exception\Notification\ChannelMessageCreatorException;

/**
 * TelegramMessageCreator
 */
class TelegramMessageCreator extends AbstractMessageCreator
{
    private const TELEGRAM_CONTACT       = 'tgId';
    private const TELEGRAM_TEMPLATE_PATH = 'telegram';

    /**
     * @throws \Exception
     */
    protected function createNotificationUsingTemplate(
        int $notificationId,
        ?array $params = null
    ): void {
        $templatePath = $this->getTemplatePath($notificationId, self::TELEGRAM_TEMPLATE_PATH);
        $this->notification = $this->renderTemplate($templatePath, $params);
    }

    /**
     * @throws ChannelMessageCreatorException
     */
    protected function selectAndSetContact(array $userContacts): void
    {
        if (empty($userContacts[self::TELEGRAM_CONTACT])) {
            throw new ChannelMessageCreatorException('Пустой контакт для телеграмм');
        }
        $this->contact = (string) $userContacts[self::TELEGRAM_CONTACT];
    }
}
