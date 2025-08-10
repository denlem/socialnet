<?php
declare(strict_types = 1);

namespace App\Service\Notification\ChannelMessageCreators;

use App\Exception\Notification\ChannelMessageCreatorException;

/**
 * EmailMessageCreator
 */
class EmailMessageCreator extends AbstractMessageCreator
{
    private const EMAIL_CONTACT         = 'email';
    private const EMAIL_TEMPLATE_PATH   = 'email';
    private const EMAIL_SUBJECT_SECTION = 'subject';
    private const EMAIL_TEXT_SECTION    = 'text';

    /**
     * @throws \Exception
     */
    protected function createNotificationUsingTemplate(
        int $notificationId,
        ?array $params = null
    ): void {
        $templatePath       = $this->getTemplatePath($notificationId, self::EMAIL_TEMPLATE_PATH);
        $this->notification = $this->renderTemplate($templatePath, $params);

        $textTemplatePath = $this->getTemplatePath(
            $notificationId,
            self::EMAIL_TEMPLATE_PATH,
            self::EMAIL_TEXT_SECTION
        );

        $this->text = $this->renderTemplate($textTemplatePath, $params);

        $subjectTemplatePath = $this->getTemplatePath(
            $notificationId,
            self::EMAIL_TEMPLATE_PATH,
            self::EMAIL_SUBJECT_SECTION
        );

        $this->subject = $this->renderTemplate($subjectTemplatePath, []);
    }

    /**
     * @throws ChannelMessageCreatorException
     */
    protected function selectAndSetContact(array $userContacts): void
    {
        if (empty($userContacts[self::EMAIL_CONTACT])) {
            throw new ChannelMessageCreatorException('Пустой email пользователя');
        }
        $this->contact = (string) $userContacts[self::EMAIL_CONTACT];
    }
}
