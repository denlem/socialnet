<?php
declare(strict_types = 1);

namespace App\Service\Notification\ChannelMessageCreators;

use Twig\Environment as TwigEnvironment;

/**
 * AbstractMessageCreator
 */
abstract class AbstractMessageCreator
{
    protected ?string       $contact;

    protected string        $notification;

    protected ?string       $template;

    protected ?string       $params;

    protected ?string       $subject = null;

    protected ?string       $text    = null;

    private TwigEnvironment $twig;

    public function __construct(TwigEnvironment $twig)
    {
        $this->twig = $twig;
    }

    abstract protected function createNotificationUsingTemplate(
        int $notificationId,
        ?array $params = null
    ): void;

    abstract protected function selectAndSetContact(array $userContacts): void;

    /**
     * createMessageData
     *
     * @param array      $userContacts
     * @param int        $notificationId
     * @param array|null $params
     */
    public function createMessageData(
        array $userContacts,
        int $notificationId,
        ?array $params = null
    ): void {
        $this->createNotificationUsingTemplate($notificationId, $params);
        $this->selectAndSetContact($userContacts);
    }

    /**
     * Получить Contact
     *
     * @return mixed
     */
    public function getContact(): ?string
    {
        return $this->contact;
    }

    /**
     * Получить Notification
     *
     * @return string
     */
    public function getNotification(): string
    {
        return $this->notification;
    }

    /**
     * Получить Template
     *
     * @return string|null
     */
    public function getTemplate(): ?string
    {
        return $this->template;
    }

    public function getSubject(): ?string
    {
        return $this->subject;
    }

    public function getText(): ?string
    {
        return $this->text;
    }

    /**
     * @param string     $templatePath
     * @param array|null $params
     *
     * @return string
     *
     * @throws \Exception
     */
    protected function renderTemplate(string $templatePath, ?array $params): string
    {
        return $this->twig->render(
            $templatePath,
            $params ?? []
        );
    }

    protected function getTemplatePath(
        int $notificationId,
        string $channelDirectoryPath,
        string $section = 'index'
    ): string {
        return \sprintf(
            'notification/ru/%s/%s/%s.html.twig',
            $notificationId,
            $channelDirectoryPath,
            $section
        );
    }
}
