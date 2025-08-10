<?php
declare(strict_types = 1);

namespace App\Form;

use App\Entity\User;
use App\Repository\UserRepository;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Callback;
use Symfony\Component\Validator\Constraints\IsTrue;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

class RegistrationFormType extends AbstractType
{
    public function __construct(private readonly UserRepository $userRepository)
    {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('username', TextType::class, [
                'constraints' => [
                    new NotBlank([
                        'message' => 'Имя пользователя обязательно для заполнения.',
                    ]),
                ],
            ])
            ->add('email', EmailType::class, [
                'constraints' => [
                    new NotBlank([
                        'message' => 'Email обязателен для заполнения.',
                    ]),
                ],
            ])
            ->add('agreeTerms', CheckboxType::class, [
                'mapped'      => false,
                'constraints' => [
                    new IsTrue([
                        'message' => 'Вы должны согласиться с документами.',
                    ]),
                ],
            ])
            ->add('plainPassword', PasswordType::class, [
                'mapped'      => false,
                'attr'        => ['autocomplete' => 'new-password'],
                'constraints' => [
                    new NotBlank([
                        'message' => 'Пожалуйста введите пароль',
                    ]),
                    new Length([
                        'min'        => 6,
                        'minMessage' => 'Ваш пароль должен быть минимум {{ limit }} символов',
                        'max'        => 4096,
                    ]),
                ],
            ])
            ->add('passwordRepeat', PasswordType::class, [
                'mapped'      => false,
                'attr'        => ['autocomplete' => 'new-password'],
                'constraints' => [
                    new NotBlank([
                        'message' => 'Пожалуйста подтвердите Ваш пароль',
                    ]),
                    new Length([
                        'min'        => 6,
                        'minMessage' => 'Ваш пароль должен быть минимум {{ limit }} символов',
                        'max'        => 4096,
                    ]),
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class'  => User::class,
            'constraints' => [
                new Callback([$this, 'validatePasswords']),
                new Callback([$this, 'validateUsernameUnique']),
            ],
        ]);
    }

    public function validatePasswords($data, ExecutionContextInterface $context): void
    {
        $form           = $context->getRoot(); // Получаем форму
        $plainPassword  = $form->get('plainPassword')->getData();
        $passwordRepeat = $form->get('passwordRepeat')->getData();

        if ($plainPassword !== $passwordRepeat) {
            $context->buildViolation('Пароли не совпадают')
                ->atPath('passwordRepeat')
                ->addViolation();
        }
    }

    public function validateUsernameUnique($data, ExecutionContextInterface $context): void
    {
        $form     = $context->getRoot();
        $username = $form->get('username')->getData();
        $isUniqueUserName = $this->userRepository->isUniqueUserName($username);
        if (!$isUniqueUserName) {
            $context->buildViolation(
                \sprintf(
                    'Такой никнейм „%s“ уже есть в базе данных!',
                    $username
                )
            )
                ->atPath('username')
                ->addViolation();
        }
    }
}