<?php

declare(strict_types=1);

namespace App\Tests\Server;

use App\Entity\BlockedSender;
use App\Entity\MailFilter;
use App\Entity\UserSettings;
use App\Server\SieveCompiler;
use PHPUnit\Framework\TestCase;

final class SieveCompilerTest extends TestCase
{
    public function testValuesStayInsideStrings(): void
    {
        $filter = new MailFilter('a@mail.test');
        $filter->name = "x\nredirect \"evil@example.org\";";
        $filter->conditions = [['field' => 'subject', 'operator' => 'contains', 'value' => '"; discard; #\\']];
        $filter->actions = [['type' => 'move', 'value' => 'A "quoted" folder']];
        $script = $this->compile([$filter]);

        self::assertStringContainsString('header :contains "subject" "\"; discard; #\\\\"', $script);
        self::assertStringContainsString('fileinto "A \"quoted\" folder";', $script);
        self::assertDoesNotMatchRegularExpression('/^redirect/m', $script);
        self::assertDoesNotMatchRegularExpression('/^\s*discard;/m', $script);
    }

    public function testFlagsComeBeforeFiling(): void
    {
        $filter = new MailFilter('a@mail.test');
        $filter->conditions = [['field' => 'from', 'operator' => 'is', 'value' => 'x@y.example']];
        $filter->actions = [['type' => 'move', 'value' => 'Work'], ['type' => 'star', 'value' => '']];
        $script = $this->compile([$filter]);

        self::assertLessThan(strpos($script, 'fileinto "Work"'), strpos($script, 'addflag'));
    }

    public function testVacationKeepsToItsDatesAndAFilterWithNoConditionIsLeftOut(): void
    {
        $settings = new UserSettings('a@mail.test');
        $settings->vacationEnabled = true;
        $settings->vacationBody = 'Away';
        $settings->vacationStart = new \DateTimeImmutable('2026-12-01');
        $script = $this->compile([new MailFilter('a@mail.test')], $settings);

        self::assertStringContainsString('currentdate :value "ge" "date" "2026-12-01"', $script);
        self::assertStringNotContainsString('allof ()', $script);
    }

    public function testBlockedDomain(): void
    {
        $blocked = new BlockedSender('a@mail.test', 'a@mail.test');
        $blocked->setPattern('spam.example');
        $script = new SieveCompiler()->compile('a@mail.test', [$blocked], [], new UserSettings('a@mail.test'), [], static fn (string $p): string => $p);

        self::assertStringContainsString('if address :domain :is "from" "spam.example"', $script);
    }

    public function testMutedConversationsAreArchivedAndTheirIdentifiersStayStrings(): void
    {
        $settings = new UserSettings('a@mail.test');
        $settings->mutedThreads = [['id' => 'abc@x.example', 'subject' => 'S'], ['id' => 'evil"];discard;#@x.example', 'subject' => 'T']];
        $script = $this->compile([], $settings);

        self::assertStringContainsString('header :contains "references" ["<abc@x.example>", "<evil\\"];discard;#@x.example>"]', $script);
        self::assertStringContainsString("fileinto \"Archive\";\n  stop;", $script);
        self::assertStringNotContainsString("\ndiscard;", $script);
    }

    /**
     * @param list<MailFilter> $filters
     */
    private function compile(array $filters, ?UserSettings $settings = null): string
    {
        return new SieveCompiler()->compile('a@mail.test', [], $filters, $settings ?? new UserSettings('a@mail.test'), [], static fn (string $p): string => $p);
    }
}
