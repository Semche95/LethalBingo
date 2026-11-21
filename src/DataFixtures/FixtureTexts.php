<?php

declare(strict_types=1);

namespace App\DataFixtures;

use Faker\Factory;
use Faker\Generator;

/**
 * Every text of the fixtures that depends on the language, in the language of
 * the set being loaded. The structure of the data (which entities, relations,
 * timings) stays in the fixtures; lists here are aligned with it by position.
 */
final readonly class FixtureTexts
{
    public function __construct(private FixtureLanguageContext $context)
    {
    }

    /**
     * Faker producing the free texts (bingo squares, notes), the same on every load.
     */
    public function faker(): Generator
    {
        $faker = Factory::create($this->context->get()->fakerLocale());
        $faker->seed(1337);

        return $faker;
    }

    /**
     * @return list<string> the names of the two groups of the usual data set
     */
    public function groupNames(): array
    {
        return $this->pick(['Alpha Company', 'Beta Company'], ['Compagnie Alpha', 'Compagnie Beta']);
    }

    public function demoGroupName(): string
    {
        return $this->pick('Demo Company', 'Compagnie Démo');
    }

    /**
     * @return list<string> labels of the categories, in the order of their index
     */
    public function categoryLabels(): array
    {
        return $this->pick(
            ['during the game', 'deaths', 'ship launch', 'other', 'the company'],
            ['pendant la game', 'morts', 'lancement du vaisseau', 'autre', 'the company'],
        );
    }

    /**
     * @return list<string> the three free rules, after the computed ones
     */
    public function freeRuleNames(): array
    {
        return $this->pick(
            ['Squares revealed on request', 'Days survived in a row', 'Maximum money ($) in 3 shifts'],
            ['Cases dévoilées à la demande', 'Jours passés d\'affilée', 'Argent maximum ($) en 3 shifts'],
        );
    }

    /**
     * @return list<string> names of the teams of the usual data set, in the order of TeamFixtures::TEAMS
     */
    public function teamNames(): array
    {
        return $this->pick(
            ['Quota Ministry', 'The Walking Wounded', 'Acceptable Losses Department', 'The Bracken Hunters', 'The Apparatus Collectors'],
            ['Ministère du quota', 'Les bras cassés', 'Service des pertes acceptables', 'Les chasseurs de bracken', 'Les collectionneurs d\'apparatus'],
        );
    }

    /**
     * @return list<string> names of the teams of the demo set, in the order of DemoFixtures::TEAMS
     */
    public function demoTeamNames(): array
    {
        return $this->pick(
            ['The Warehouse Rats', 'The Quota Daredevils', 'The Dead Flashlight Brigade'],
            ['Les Rats d\'entrepôt', 'Les Casse-cous du quota', 'La Brigade des lampes mortes'],
        );
    }

    /**
     * @return list<string> labels of the squares of the demo bingos, in the order of DemoFixtures::SQUARE_CATEGORIES
     */
    public function demoSquareLabels(): array
    {
        return $this->pick(
            [
                'A player is killed by a Bracken',
                'A Coil-head catches someone',
                'A Giant Sapsucker egg is stolen',
                'A Forest Keeper eats a player',
                'Someone falls off a cliff',
                'An Old Bird wakes up',
                'A player forgets the shovel at the warehouse',
                'A Jester pops out of its box',
                'A Nutcracker shoots at the team',
                'Someone stays locked behind a code door',
                'A Hoarding Bug keeps its loot',
                'A player is brought back by the Ship Teleporter',
                'A storm breaks out during the shift',
                'A Thumper chases the team',
                'A mine explodes under a player',
                'The ship takes off without a teammate',
                'The quota is met before the deadline',
                'An Apparatus is pulled',
                'Someone sells an item for a pittance',
                'A player throws an item over the railing',
                'The Terminal is used to open a door',
                'A Bunker Spider traps a player',
                'A player launches the ship too early',
                'A Snare Flea drops on a teammate',
                'An Eyeless Dog spots the team',
                'A player gets lost in the mansion',
                'The Company Building is visited',
                'A player exceeds the quota alone',
                'A Hygrodere engulfs a player',
                'The radio is used to guide a teammate',
                'A Maneater chases the team',
                'A player forgets to recharge their flashlight',
                'The ship is visited by an entity',
                'A player survives alone on the last day',
                'A Spore Lizard is narrowly avoided',
                'Someone sings into the proximity mic',
                'A Baboon Hawk steals an item',
                'A Circuit Bee attacks the team',
                'A player earns more than $500 in a day',
                'A Locker is opened by mistake',
            ],
            [
                'Un joueur se fait tuer par un Bracken',
                'Un Coil-head attrape quelqu\'un',
                'Une Giant Sapsucker est volée',
                'Un Forest Keeper dévore un joueur',
                'Quelqu\'un tombe d\'une falaise',
                'Une Old Bird est réveillée',
                'Un joueur oublie la pelle à l\'entrepôt',
                'Un Jester sort de sa boîte',
                'Un Nutcracker tire sur l\'équipe',
                'Quelqu\'un reste enfermé dans une porte à code',
                'Une Hoarding Bug garde son butin',
                'Un joueur est ramené par le Ship Teleporter',
                'Une tempête éclate pendant le shift',
                'Un Thumper poursuit l\'équipe',
                'Une mine explose sous un joueur',
                'Le vaisseau décolle sans un équipier',
                'Le quota est atteint avant l\'échéance',
                'Une Apparatus est retirée',
                'Quelqu\'un vend un objet à un prix dérisoire',
                'Un joueur jette un objet par-dessus la rambarde',
                'Le Terminal est utilisé pour ouvrir une porte',
                'Un Bunker Spider piège un joueur',
                'Un joueur lance le vaisseau trop tôt',
                'Un Snare Flea tombe sur un équipier',
                'Une Eyeless Dog repère l\'équipe',
                'Un joueur s\'égare dans le manoir',
                'Le Company Building est visité',
                'Un joueur dépasse le quota à lui seul',
                'Un Hygrodere engloutit un joueur',
                'La radio est utilisée pour guider un équipier',
                'Un Maneater poursuit l\'équipe',
                'Un joueur oublie de recharger sa lampe',
                'Le vaisseau est visité par une entité',
                'Un joueur survit seul au dernier jour',
                'Un Spore Lizard est évité de justesse',
                'Quelqu\'un chante dans le micro de proximité',
                'Un Baboon Hawk vole un objet',
                'Une Circuit Bee attaque l\'équipe',
                'Un joueur gagne plus de 500 $ en un jour',
                'Un Locker est ouvert par erreur',
            ],
        );
    }

    public function demoFinishedGameNote(): string
    {
        return $this->pick('The Bracken behind the door', 'Le Bracken derrière la porte');
    }

    public function demoInProgressGameNote(): string
    {
        return $this->pick('First death of the game', 'Première mort de la partie');
    }

    /**
     * @template T
     *
     * @param T $english
     * @param T $french
     *
     * @return T
     */
    private function pick(mixed $english, mixed $french): mixed
    {
        return match ($this->context->get()) {
            FixtureLanguage::En => $english,
            FixtureLanguage::Fr => $french,
        };
    }
}
