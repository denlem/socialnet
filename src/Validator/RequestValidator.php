<?php
declare(strict_types = 1);

namespace App\Validator;

use App\Exception\ValidatorException;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\Constraints\GroupSequence;
use Symfony\Component\Validator\ConstraintViolationListInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use function count;
use function sprintf;

/**
 * RequestApiValidator
 */
readonly class RequestValidator
{
    /**
     * Конструктор.
     */
    public function __construct(private ValidatorInterface $validator)
    {
    }

    /**
     * @param mixed                                                 $objectValidate The value to validate
     * @param Constraint|Constraint[]                               $constraints    The constraint(s) to validate
     *                                                                              against
     * @param string|GroupSequence|array<string|GroupSequence>|null $groups         The validation groups to validate.
     *                                                                              If none is given, "Default" is
     *                                                                              assumed
     *
     * @throws ValidatorException
     */
    public function validate(mixed $objectValidate, array|Constraint $constraints = null, $groups = null): void
    {
        $validationResult = $this->validator->validate($objectValidate, $constraints, $groups);
        $this->checkValidationResult($validationResult);
    }

    /**
     * checkValidationResult
     *
     *
     * @throws ValidatorException
     */
    private function checkValidationResult(
        ConstraintViolationListInterface $validationResult
    ): void {
        if (count($validationResult) > 0) {
            foreach ($validationResult as $error) {
                $errorData[] = $error->getMessage();
            }
            throw new ValidatorException(
                implode(', ', $errorData)
            //                sprintf('%s %s', 'Ошибка параметров запроса:', implode(', ', $errorData))
            );
        }
    }
}
