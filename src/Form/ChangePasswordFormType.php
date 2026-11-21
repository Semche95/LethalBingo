<?php

namespace App\Form;

use App\Validator\NotContainingUsername;
use App\Validator\NotCurrentPassword;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Security\Core\Validator\Constraints\UserPassword;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\PasswordStrength;

/**
 * @extends AbstractType<array<string, mixed>>
 */
class ChangePasswordFormType extends AbstractType
{
    /**
     * Rules of a new password, also listed under the field and checked as the user
     * types: each message is the label of its line in that list.
     *
     * @return list<Constraint>
     */
    public static function newPasswordCriteria(): array
    {
        return [
            new Length(min: 12, max: 4096, minMessage: 'password.criteria.min_length', maxMessage: 'password.criteria.max_length'),
            new PasswordStrength(minScore: PasswordStrength::STRENGTH_MEDIUM, message: 'password.criteria.strength'),
            new NotContainingUsername(),
            new NotCurrentPassword(),
        ];
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('currentPassword', PasswordType::class, [
                'label' => 'form.password.current',
                'always_empty' => false,
                'attr' => [
                    'autocomplete' => 'current-password',
                ],
                'constraints' => [
                    new NotBlank(message: 'password.current.required'),
                    new UserPassword(message: 'password.current.incorrect'),
                ],
            ])
            ->add('plainPassword', RepeatedType::class, [
                'type' => PasswordType::class,
                'options' => [
                    'always_empty' => false,
                ],
                'first_options' => [
                    'label' => 'form.password.new',
                    'attr' => [
                        'autocomplete' => 'new-password',
                    ],
                ],
                'second_options' => [
                    'label' => 'form.password.confirm',
                    'attr' => [
                        'autocomplete' => 'new-password',
                    ],
                ],
                'invalid_message' => 'password.mismatch',
                'constraints' => [
                    new NotBlank(message: 'password.required'),
                    ...self::newPasswordCriteria(),
                ],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => null,
        ]);
    }
}
