<?php

declare(strict_types=1);

namespace App\DataFixtures;

/**
 * Accounts of the demo data set. Their credentials are public: the login page
 * of the demo instance (DEMO_MODE) displays them.
 */
final class DemoAccounts
{
    public const string REFEREE_USERNAME = 'arbitre-demo';
    public const string ADMIN_USERNAME = 'admin-demo';
    public const string PASSWORD = 'demo';
    public const string GROUP_NAME = 'Compagnie Démo';

    private function __construct()
    {
    }
}
