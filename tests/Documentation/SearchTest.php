<?php

declare(strict_types=1);

namespace App\Tests\Documentation;

use App\Documentation\Search;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

final class SearchTest extends TestCase
{
    #[TestWith(['mot de passe oublié', 'Mot de passe oublié'])]
    #[TestWith(['motdepasse oublie', 'Mot de passe oublié'])]
    #[TestWith(['poubelle', 'Corbeille'])]
    #[TestWith(['corbeile', 'Corbeille'])]
    #[TestWith(['2fa', 'Double authentification'])]
    #[TestWith(['comment supprimer un message', 'Corbeille'])]
    public function testFinds(string $query, string $expected): void
    {
        $make = static fn (string $section, string $text): array => ['page' => 'p', 'title' => 'Aide', 'section' => $section, 'id' => 'x', 'text' => $text];
        $results = Search::find([
            $make('Corbeille', 'Supprimer un message le met dans la corbeille.'),
            $make('Mot de passe oublié', 'Personne ne peut le retrouver.'),
            $make('Double authentification', 'Un code de vérification après le mot de passe.'),
            $make('Thèmes', 'Couleurs et densité.'),
        ], Search::words($query), 3);
        self::assertSame($expected, $results[0]['section'] ?? null);
    }

    public function testNothingForNothing(): void
    {
        self::assertSame([], Search::words('  ?! '));
        self::assertSame([], Search::find([['page' => 'p', 'title' => 'a', 'section' => 'b', 'id' => '', 'text' => 'c']], ['zzzzzz'], 5));
        // Only words too common to mean anything: kept rather than nothing.
        self::assertSame(['le'], Search::words('le'));
    }
}
