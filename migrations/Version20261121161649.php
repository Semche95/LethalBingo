<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261121161649 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Game slug: 12 characters and a CHECK on its alphanumeric format';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE game ALTER slug TYPE VARCHAR(12)');
        $this->addSql("ALTER TABLE game ADD CONSTRAINT game_slug_format CHECK (slug ~ '^[a-zA-Z0-9]{12}$')");
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE game DROP CONSTRAINT game_slug_format');
        $this->addSql('ALTER TABLE game ALTER slug TYPE VARCHAR(255)');
    }
}
