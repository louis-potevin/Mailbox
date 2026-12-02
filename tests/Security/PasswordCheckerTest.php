<?php

declare(strict_types=1);

namespace App\Tests\Security;

use App\Security\PasswordChecker;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\Constraints\NotCompromisedPasswordValidator;
use Symfony\Component\Validator\ConstraintValidatorFactoryInterface;
use Symfony\Component\Validator\ConstraintValidatorInterface;
use Symfony\Component\Validator\Validation;

final class PasswordCheckerTest extends TestCase
{
    private const string LEAKED = 'Thisismypassword1!';

    /** @var list<string> */
    private array $sent = [];

    private function checker(?MockResponse $answer = null): PasswordChecker
    {
        $hash = strtoupper(sha1(self::LEAKED));
        $http = new MockHttpClient(function (string $method, string $url) use ($hash, $answer): MockResponse {
            $this->sent[] = $url;

            return $answer ?? new MockResponse("0018A45C4D1DEF81644B54AB7F969B88D65:3\r\n".substr($hash, 5).":4210\r\n");
        });
        $factory = new class($http) implements ConstraintValidatorFactoryInterface {
            public function __construct(private readonly MockHttpClient $http)
            {
            }

            public function getInstance(Constraint $constraint): ConstraintValidatorInterface
            {
                $class = $constraint->validatedBy();

                return NotCompromisedPasswordValidator::class === $class ? new NotCompromisedPasswordValidator($this->http) : new $class();
            }
        };

        return new PasswordChecker(Validation::createValidatorBuilder()->setConstraintValidatorFactory($factory)->getValidator());
    }

    public function testALeakedPasswordIsRefusedAndOnlyFiveCharactersOfItsDigestLeave(): void
    {
        self::assertStringContainsString('data leak', (string) $this->checker()->problem(self::LEAKED, 'bob@mail.test'));
        self::assertCount(1, $this->sent);
        self::assertStringEndsWith('/range/'.substr(strtoupper(sha1(self::LEAKED)), 0, 5), $this->sent[0]);
        self::assertStringNotContainsString(self::LEAKED, $this->sent[0]);
    }

    public function testAPasswordNotInTheLeaksPasses(): void
    {
        self::assertNull($this->checker()->problem('Tartine-Confiture-42', 'bob@mail.test'));
    }

    public function testAWeakPasswordIsRefusedBeforeAnythingIsSent(): void
    {
        self::assertNotNull($this->checker()->problem('P@ssw0rd2026!', 'bob@mail.test'));
        self::assertSame([], $this->sent);
    }

    public function testWhenTheServiceIsDownTheLocalRulesStillDecide(): void
    {
        $checker = $this->checker(new MockResponse('', ['http_code' => 503]));
        self::assertNull($checker->problem('Tartine-Confiture-42', 'bob@mail.test'));
        self::assertNotNull($checker->problem('Azerty123456!', 'bob@mail.test'));
    }
}
