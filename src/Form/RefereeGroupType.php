<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\RefereeGroup;
use App\Repository\RefereeGroupRepository;
use Doctrine\ORM\QueryBuilder;
use SortDirection;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Choice of a group of referees, by name.
 *
 * @extends AbstractType<RefereeGroup>
 */
class RefereeGroupType extends AbstractType
{
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'class' => RefereeGroup::class,
            'label' => 'form.group.label',
            'placeholder' => 'form.placeholder.choose',
            'choice_label' => 'name',
            'choice_translation_domain' => false,
            'query_builder' => static fn (RefereeGroupRepository $groups): QueryBuilder => $groups->createQueryBuilder('g')->orderBy('g.name', SortDirection::Ascending),
        ]);
    }

    public function getParent(): string
    {
        return EntityType::class;
    }
}
