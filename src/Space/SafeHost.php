<?php

declare(strict_types=1);

namespace App\Space;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\IpUtils;

/**
 * Resolves the servers users give. The connection then goes to the address
 * that was checked: a name cannot lead to our own network, even by changing
 * its answer between the check and the connection.
 */
final readonly class SafeHost
{
    public function __construct(#[Autowire(env: 'bool:MAILBOX_ALLOW_PRIVATE_SERVERS')] private bool $allowPrivate)
    {
    }

    /**
     * @throws \InvalidArgumentException with a message for the user
     */
    public function resolve(string $host): string
    {
        $addresses = false !== filter_var($host, \FILTER_VALIDATE_IP) ? [$host] : (gethostbynamel($host) ?: []);
        if ([] === $addresses) {
            foreach (@dns_get_record($host, \DNS_AAAA) ?: [] as $record) {
                $addresses[] = (string) ($record['ipv6'] ?? '');
            }
        }
        $addresses = array_filter($addresses);
        if ([] === $addresses) {
            throw new \InvalidArgumentException('This server does not exist.');
        }
        foreach ($addresses as $address) {
            if ($this->allowPrivate || self::isPublic($address)) {
                return $address;
            }
        }
        throw new \InvalidArgumentException('This server cannot be used.');
    }

    public function allowsPrivate(): bool
    {
        return $this->allowPrivate;
    }

    public static function isPublic(string $ip): bool
    {
        // ::ffff:10.0.0.1 is 10.0.0.1.
        if (1 === preg_match('/^::ffff:(\d+\.\d+\.\d+\.\d+)$/i', $ip, $m)) {
            $ip = $m[1];
        }

        return false !== filter_var($ip, \FILTER_VALIDATE_IP, \FILTER_FLAG_NO_PRIV_RANGE | \FILTER_FLAG_NO_RES_RANGE)
            && !IpUtils::isPrivateIp($ip)
            && !IpUtils::checkIp($ip, ['100.64.0.0/10', '192.0.0.0/24', '198.18.0.0/15', '224.0.0.0/4', '64:ff9b::/96', '2002::/16', 'ff00::/8', '100::/64']);
    }
}
