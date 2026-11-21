<?php

namespace App\Form;

use App\Entity\Team;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\UX\LiveComponent\Form\Type\LiveCollectionType;

/**
 * @extends AbstractType<Team>
 */
class TeamFormType extends AbstractType
{
    public function __construct(private readonly RefereeGroupField $groupField)
    {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        // The games of a team are in its group: it stays there while it has games.
        $hasGames = $builder->getData() instanceof Team && !$builder->getData()->getGames()->isEmpty();
        $this->groupField->add($builder, $hasGames, 'form.team.group_locked');

        $builder
            ->add('name', options: ['label' => 'form.team.name', 'empty_data' => ''])
            ->add('members', LiveCollectionType::class, [
                'entry_type' => TeamMemberFormType::class,
                'entry_options' => ['label' => false],
                'label' => false,
                'allow_add' => true,
                'allow_delete' => true,
                'by_reference' => false,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Team::class,
        ]);
    }
}
