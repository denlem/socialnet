<?php
declare(strict_types = 1);

namespace App\Service\Notification\ChannelMessageCreators;

/**
 * WebSiteNotificationMessageCreator
 */
class WebSiteNotificationMessageCreator extends AbstractMessageCreator
{
    private const WEBSITE_TEMPLATE_PATH = 'website';

    /**
     * @throws \Exception
     */
    protected function createNotificationUsingTemplate(
        int $notificationId,
        ?array $params = null
    ): void {
        $templatePath = $this->getTemplatePath($notificationId, self::WEBSITE_TEMPLATE_PATH);
        $this->notification = $this->renderTemplate($templatePath, $params);
    }

    protected function selectAndSetContact(array $userContacts): void
    {
        $this->contact = null;
    }
}
