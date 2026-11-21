<?php

declare(strict_types=1);

namespace App\Form;

use App\Dto\BingoDto;
use App\Entity\Rule;
use App\Repository\RuleRepository;
use App\Twig\RuleLabelExtension;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @extends AbstractType<BingoDto>
 */
class BingoFormType extends AbstractType
{
    public function __construct(
        private readonly RuleRepository $ruleRepository,
        private readonly RefereeGroupField $groupField,
        private readonly RuleLabelExtension $ruleLabel,
    ) {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $this->groupField->add($builder, $options['group_locked'], 'form.bingo.group_locked');

        $builder
            ->add('round', IntegerType::class, ['label' => 'form.bingo.round', 'attr' => ['min' => 1, 'pattern' => '[0-9]*']])
            ->add('season', IntegerType::class, ['label' => 'form.bingo.season', 'attr' => ['min' => 1, 'pattern' => '[0-9]*']])
            ->add('rules', EntityType::class, [
                'label' => 'form.bingo.rules',
                'help' => 'form.bingo.rules_help',
                'help_attr' => ['class' => 'mb-2'],
                'class' => Rule::class,
                'choices' => $this->ruleRepository->findAllOrdered(),
                'choice_label' => $this->ruleLabel->label(...),
                // The bingo form only shows the rules of the chosen group (referee--bingo-form).
                'choice_attr' => static fn (Rule $rule): array => ['data-group-id' => $rule->getRefereeGroup()?->getId()],
                'choice_translation_domain' => false,
                'multiple' => true,
                'expanded' => true,
                'required' => false,
            ])
            // Squares indexed by row then column, rendered by the BingoCard component
            ->add('squares', CollectionType::class, [
                'entry_type' => CollectionType::class,
                'entry_options' => [
                    'entry_type' => BingoSquareFormType::class,
                    'allow_add' => true,
                    'prototype' => false,
                ],
                'allow_add' => true,
                'prototype' => false,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => BingoDto::class,
            // The games of a bingo are in its group: it stays there while it has games.
            'group_locked' => false,
        ]);
        $resolver->setAllowedTypes('group_locked', 'bool');
    }
}
