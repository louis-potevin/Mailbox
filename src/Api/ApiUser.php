<?php

declare(strict_types=1);

namespace App\Api;

use App\Entity\ApiToken;
use Symfony\Component\HttpFoundation\Request;

/** The access behind the current API request. */
final readonly class ApiUser
{
    public const string ATTRIBUTE = '_api_user';

    public function __construct(
        public ApiToken $token,
        #[\SensitiveParameter] private \SensitiveParameterValue $password,
    ) {
    }

    public static function of(Request $request): ?self
    {
        $user = $request->attributes->get(self::ATTRIBUTE);

        return $user instanceof self ? $user : null;
    }

    public function password(): string
    {
        return (string) $this->password->getValue();
    }

    public function can(Scope $scope): bool
    {
        return \in_array($scope->value, $this->token->scopes, true);
    }
}
