<?php
declare(strict_types = 1);

namespace App\Validator\Constraint;

use App\Repository\UserRepository;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

class SettingsConstraint
{
    public function __construct(private UserRepository $userRepository)
    {
    }

    public function createSettingsDataConstraint(int $userId): Constraint
    {
        return new Assert\Collection([
            'fields'               => [
                'username'    => new Assert\Required([
                    new Assert\NotBlank(['message' => 'Пустое поле username']),
                    new Assert\Type([
                        'type'    => 'string',
                        'message' => 'Для поля username значение {{ value }} не соответствует типу {{ type }}.',
                    ]),
                    new Assert\Regex([
                        //                        'pattern' => '/^[\w-]+[\!*\?*@*#*.*\$*%*&*\w-]*$/',
                        'pattern' => '/^[\w-]+$/',
                        'match'   => true,
                        'message' => 'Для поля username значение {{ value }} должно содержать буквы или цифры',
                    ]),
                    new Assert\Length([
                        'min'        => 3,
                        'max'        => 50,
                        'minMessage' => 'Поле username слишком короткое. Должно быть равно {{ limit }} символам или больше.',
                        'maxMessage' => 'Поле username слишком длинное. Должно быть равно {{ limit }} символам или меньше.',
                    ]),
                    new Assert\Callback(function ($value, ExecutionContextInterface $context) use ($userId) {
                        $isUniqueUserName = $this->userRepository->isUniqueUserNameByuserId($userId, $value);
                        if (!$isUniqueUserName) {
                            $context->buildViolation(
                                \sprintf(
                                    'Такой никнейм "%s" уже есть в базе данных!',
                                    $value
                                )
                            )->addViolation();
                        }
                    }),
                ]),
                'email'       => new Assert\Required([
                    new Assert\NotBlank(
                        ['message' => 'Пустое поле email']
                    ),
                    new Assert\Type([
                        'type'    => 'string',
                        'message' => 'Для поля email значение {{ value }} не соответствует типу {{ type }}.',
                    ]),
                    new Assert\Length([
                        'min'        => 3,
                        'max'        => 256,
                        'minMessage' => 'Поле email должно быть длиной более {{ limit }} символов',
                        'maxMessage' => 'Поле email должно быть длиной менее {{ limit }} символов',
                    ]),
                    new Assert\Email([
                        'message' => 'Поле email "{{ value }}" не является имейлом.',
                    ]),
                    new Assert\Callback(function ($value, ExecutionContextInterface $context) use ($userId) {
                        $isUniqueUserName = $this->userRepository->isUniqueEmailByUserId($userId, $value);
                        if (!$isUniqueUserName) {
                            $context->buildViolation(
                                \sprintf(
                                    'Такой никнейм "%s" уже есть в базе данных!',
                                    $value
                                )
                            )->addViolation();
                        }
                    }),
                ]),
            ],
            'allowExtraFields'     => true,
        ]);
    }
}
