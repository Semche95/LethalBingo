<?php

declare(strict_types=1);

namespace App\Doctrine;

use App\Entity\RefereeGroup;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\Query\Filter\SQLFilter;

/**
 * Restricts every query on an entity owned by a group (users, teams, bingos,
 * games, rules) to the group of the signed-in referee: what lies in another
 * group is neither listed nor found by id. Enabled by RefereeGroupFilterListener
 * with the "group_id" parameter; an administrator runs without it.
 */
final class RefereeGroupFilter extends SQLFilter
{
    public const string NAME = 'referee_group';
    public const string PARAMETER = 'group_id';

    public function addFilterConstraint(ClassMetadata $targetEntity, string $targetTableAlias): string
    {
        if (!$targetEntity->hasAssociation('refereeGroup') || $targetEntity->getAssociationTargetClass('refereeGroup') !== RefereeGroup::class) {
            return '';
        }

        return \sprintf(
            '%s.%s = %s',
            $targetTableAlias,
            $targetEntity->getSingleAssociationJoinColumnName('refereeGroup'),
            $this->getParameter(self::PARAMETER),
        );
    }
}
