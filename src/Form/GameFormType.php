<?php

declare(strict_types=1);

namespace App\Form;

use App\Dto\GameDto;
use App\Entity\GameRound;
use App\Entity\RefereeGroup;
use App\Entity\Team;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\QueryBuilder;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * @extends AbstractType<GameDto>
 */
class GameFormType extends AbstractType
{
    // Searchable select that loses focus once a choice is made.
    private const array SELECT_OPTIONS = [
        'placeholder' => 'form.placeholder.choose',
        'attr' => [
            'data-controller' => 'symfony--ux-autocomplete--autocomplete single-select-blur',
        ],
    ];

    public function __construct(
        private readonly RolledBackTeamSubscriber $rolledBackTeamSubscriber,
        private readonly TranslatorInterface $translator,
    ) {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->addEventSubscriber($this->rolledBackTeamSubscriber);
        // The game takes the group of its team: only the teams and rounds of that group are offered.
        $inGroup = static fn (EntityRepository $repository): QueryBuilder => $repository->createQueryBuilder('o')
            ->where('o.refereeGroup = :group')
            ->setParameter('group', $options['referee_group']);
        $builder
            ->add('team', EntityType::class, [
                'class' => Team::class,
                'label' => 'form.game.team',
                'choice_translation_domain' => false,
                'query_builder' => $inGroup,
                ...self::SELECT_OPTIONS,
                'attr' => [
                    ...self::SELECT_OPTIONS['attr'],
                    'data-action' => 'referee--game-form#disablePlayedRounds',
                ],
            ])
            ->add('round', EntityType::class, [
                'class' => GameRound::class,
                'query_builder' => $inGroup,
                'label' => 'form.game.round',
                'choice_translation_domain' => false,
                ...self::SELECT_OPTIONS,
                'choice_label' => $this->roundChoiceLabel(...),
                'choice_attr' => fn (GameRound $gameRound): array => $gameRound->isComplete() ? [] : ['disabled' => 'disabled'],
            ])
            ->add('hasCountdown', CheckboxType::class, [
                'label' => 'form.game.has_countdown',
                'required' => false,
                'attr' => ['data-referee--game-form-target' => 'hasCountdown'],
            ])
            ->add('countdownHours', IntegerType::class, [
                'label' => 'form.game.countdown_hours',
                'required' => false,
                'attr' => [
                    'min' => 0,
                    'max' => GameDto::MAX_COUNTDOWN_HOURS,
                    'data-referee--game-form-target' => 'countdownHours',
                ],
            ])
            ->add('countdownMinutes', IntegerType::class, [
                'label' => 'form.game.countdown_minutes',
                'required' => false,
                'attr' => [
                    'min' => 0,
                    'max' => GameDto::MAX_COUNTDOWN_MINUTES,
                    'data-referee--game-form-target' => 'countdownMinutes',
                ],
            ]);
    }

    private function roundChoiceLabel(GameRound $gameRound): string
    {
        $label = $gameRound->getLabel()->trans($this->translator);

        return $gameRound->isComplete() ? $label : $this->translator->trans('form.game.round_incomplete', ['%round%' => $label]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => GameDto::class,
        ]);
        $resolver->setRequired('referee_group');
        $resolver->setAllowedTypes('referee_group', ['null', RefereeGroup::class]);
    }
}
