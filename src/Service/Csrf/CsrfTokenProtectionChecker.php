<?php
declare(strict_types = 1);

namespace App\Service\Csrf;

use App\Exception\CSRFTokenException;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Component\HttpFoundation\Request;

/**
 * todo: написать описание для класса CsrfTokenProtectionChecker
 */
class CsrfTokenProtectionChecker
{
    public function __construct(
        readonly private CsrfTokenManagerInterface $csrfTokenManager,
        readonly private bool $useCSRFTokenProtection,
    ) {
    }

    /**
     * @throws CSRFTokenException
     */
    public function checkCSRFToken(Request $request, string $formName): true
    {
        if (!$this->useCSRFTokenProtection === true) {
            return true;
        }

        if ($this->csrfTokenManager === null) {
            throw new CSRFTokenException('Ошибка сервиса CsrfTokenManagerInterface');
        }

        $token = $request->request->get('_token');
        if ($token === null) {
            throw new CSRFTokenException('Ошибка токена. Токен отсутствует');
        }
        if (!$this->csrfTokenManager->isTokenValid(new CsrfToken($formName, $token))) {
            throw new CSRFTokenException('Ошибка проверки токена. Токен невалидный');
        }

        return true;
    }
}
