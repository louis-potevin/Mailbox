<?php

declare(strict_types=1);

namespace App\Server;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Checks the DNS records a mail domain needs to receive mail and to have its
 * mail accepted by others (MX, SPF, DKIM, DMARC, PTR...).
 */
final readonly class DnsChecker
{
    public function __construct(
        #[Autowire(param: 'mailbox.domain')] private string $domain,
        #[Autowire(param: 'mailbox.hostname')] private string $hostname,
        #[Autowire(param: 'mailbox.dkim_selector')] private string $selector,
    ) {
    }

    public function domain(): string
    {
        return $this->domain;
    }

    public function hostname(): string
    {
        return $this->hostname;
    }

    /**
     * @return array<string, string> placeholders of the checks' texts
     */
    public function parameters(): array
    {
        return ['{domain}' => $this->domain, '{host}' => $this->hostname, '{selector}' => $this->selector];
    }

    /**
     * @param string|null $dkimKey public key published by the mail server ("v=DKIM1; k=rsa; p=…")
     *
     * @return list<DnsCheck>
     */
    public function run(?string $dkimKey = null): array
    {
        $domain = $this->domain;
        $host = $this->hostname;
        $ips = $this->addresses($host);

        return [
            $this->mx($domain, $host),
            $this->hostAddress($host, $ips),
            $this->spf($domain),
            $this->dkim($domain, $dkimKey),
            $this->dmarc($domain),
            $this->ptr($host, $ips),
            $this->srv($domain, $host),
            $this->mtaSts($domain),
        ];
    }

    private function mx(string $domain, string $host): DnsCheck
    {
        $records = $this->records($domain, \DNS_MX);
        $found = array_map(static fn (array $r): string => \sprintf('%d %s', $r['pri'], $r['target']), $records);
        $targets = array_map(static fn (array $r): string => strtolower(rtrim($r['target'], '.')), $records);
        $expected = \sprintf('%s. 3600 IN MX 10 %s.', $domain, $host);
        $why = 'Tells other servers where to deliver mail for {domain}.';

        return match (true) {
            [] === $records => new DnsCheck('MX', DnsCheck::ERROR, 'No MX record: nobody can send you mail.', [], $expected, $why),
            !\in_array(strtolower($host), $targets, true) => new DnsCheck('MX', DnsCheck::ERROR, 'MX points elsewhere: mail goes to another server.', $found, $expected, $why),
            \count($targets) > 1 => new DnsCheck('MX', DnsCheck::WARNING, 'Several MX records: check that all of them are yours.', $found, null, $why),
            default => new DnsCheck('MX', DnsCheck::OK, 'Mail for {domain} is delivered to {host}.', $found, null, $why),
        };
    }

    /**
     * @param list<string> $ips
     */
    private function hostAddress(string $host, array $ips): DnsCheck
    {
        $why = 'The mail server name must resolve to its public address.';

        return [] === $ips
            ? new DnsCheck('A / AAAA', DnsCheck::ERROR, '{host} has no address.', [], \sprintf('%s. 3600 IN A <public IPv4 of the server>', $host), $why)
            : new DnsCheck('A / AAAA', DnsCheck::OK, '{host} resolves.', $ips, null, $why);
    }

    private function spf(string $domain): DnsCheck
    {
        $spf = array_values(array_filter($this->txt($domain), static fn (string $t): bool => str_starts_with(strtolower($t), 'v=spf1')));
        $expected = \sprintf('%s. 3600 IN TXT "v=spf1 mx -all"', $domain);
        $why = 'Lists the servers allowed to send mail for {domain}; without it, mail is often marked as spam.';

        return match (true) {
            [] === $spf => new DnsCheck('SPF', DnsCheck::ERROR, 'No SPF record.', [], $expected, $why),
            \count($spf) > 1 => new DnsCheck('SPF', DnsCheck::ERROR, 'Several SPF records: receivers ignore all of them.', $spf, $expected, $why),
            !preg_match('/\b(mx|a:'.preg_quote($this->hostname, '/').'|ip[46]:)/i', $spf[0]) => new DnsCheck('SPF', DnsCheck::WARNING, 'SPF does not seem to include this server (mx).', $spf, $expected, $why),
            str_ends_with(strtolower($spf[0]), '+all') => new DnsCheck('SPF', DnsCheck::ERROR, '"+all" lets anyone send as you.', $spf, $expected, $why),
            default => new DnsCheck('SPF', DnsCheck::OK, 'SPF allows this server.', $spf, null, $why),
        };
    }

    private function dkim(string $domain, ?string $key): DnsCheck
    {
        $name = \sprintf('%s._domainkey.%s', $this->selector, $domain);
        $found = array_values(array_filter($this->txt($name), static fn (string $t): bool => str_contains($t, 'p=')));
        $expected = \sprintf('%s. 3600 IN TXT "%s"', $name, $key ?? 'v=DKIM1; k=rsa; p=<public key from the mail server>');
        $why = 'Signs outgoing mail so receivers can check it really comes from {domain}.';
        $normalize = static fn (string $v): ?string => preg_replace('/\s+/', '', $v);

        return match (true) {
            [] === $found => new DnsCheck('DKIM', DnsCheck::ERROR, 'No DKIM key published for selector {selector}.', [], $expected, $why),
            null !== $key && $normalize($found[0]) !== $normalize($key) => new DnsCheck('DKIM', DnsCheck::ERROR, 'The published key differs from the server\'s key.', $found, $expected, $why),
            default => new DnsCheck('DKIM', DnsCheck::OK, 'DKIM key published.', $found, null, $why),
        };
    }

    private function dmarc(string $domain): DnsCheck
    {
        $found = array_values(array_filter($this->txt('_dmarc.'.$domain), static fn (string $t): bool => str_starts_with(strtolower($t), 'v=dmarc1')));
        $expected = \sprintf('_dmarc.%s. 3600 IN TXT "v=DMARC1; p=quarantine; adkim=s; aspf=s"', $domain);
        $why = 'Tells receivers what to do with mail failing SPF and DKIM (protects against spoofing).';

        return match (true) {
            [] === $found => new DnsCheck('DMARC', DnsCheck::ERROR, 'No DMARC policy.', [], $expected, $why),
            1 === preg_match('/p=none/i', $found[0]) => new DnsCheck('DMARC', DnsCheck::WARNING, 'Policy "none": spoofed mail is still delivered.', $found, $expected, $why),
            default => new DnsCheck('DMARC', DnsCheck::OK, 'DMARC policy in place.', $found, null, $why),
        };
    }

    /**
     * @param list<string> $ips
     */
    private function ptr(string $host, array $ips): DnsCheck
    {
        $why = 'Receivers check that the server\'s address resolves back to its name. Set it at your hosting provider.';
        if ([] === $ips) {
            return new DnsCheck('PTR (reverse)', DnsCheck::WARNING, 'Cannot check without an address.', [], null, $why);
        }
        $found = [];
        $ok = true;
        foreach ($ips as $ip) {
            $name = @gethostbyaddr($ip);
            $found[] = $ip.' → '.($name && $name !== $ip ? $name : '(none)');
            $ok = $ok && $name === $host;
        }

        return $ok
            ? new DnsCheck('PTR (reverse)', DnsCheck::OK, 'Reverse DNS matches {host}.', $found, null, $why)
            : new DnsCheck('PTR (reverse)', DnsCheck::WARNING, 'Reverse DNS does not return {host}.', $found, \sprintf('<reverse of %s> PTR %s.', $ips[0], $host), $why);
    }

    private function srv(string $domain, string $host): DnsCheck
    {
        $found = [];
        foreach (['_imaps._tcp', '_submission._tcp'] as $service) {
            foreach ($this->records($service.'.'.$domain, \DNS_SRV) as $r) {
                $found[] = \sprintf('%s %d %s', $service, $r['port'], $r['target']);
            }
        }
        $why = 'Lets mail apps (Thunderbird, phones) find the server settings by themselves.';

        return \count($found) >= 2
            ? new DnsCheck('Autoconfiguration (SRV)', DnsCheck::OK, 'Mail apps can find the server.', $found, null, $why)
            : new DnsCheck('Autoconfiguration (SRV)', DnsCheck::WARNING, 'Optional: mail apps will ask users for the server.', $found, \sprintf("_imaps._tcp.%1\$s. 3600 IN SRV 0 1 993 %2\$s.\n_submission._tcp.%1\$s. 3600 IN SRV 0 1 587 %2\$s.", $domain, $host), $why);
    }

    private function mtaSts(string $domain): DnsCheck
    {
        $found = array_values(array_filter($this->txt('_mta-sts.'.$domain), static fn (string $t): bool => str_starts_with(strtolower($t), 'v=stsv1')));
        $why = 'Optional: forces other servers to use TLS when they deliver to you.';

        return [] === $found
            ? new DnsCheck('MTA-STS', DnsCheck::WARNING, 'Optional, not set up.', [], \sprintf('_mta-sts.%s. 3600 IN TXT "v=STSv1; id=%s"', $domain, date('Ymd')), $why)
            : new DnsCheck('MTA-STS', DnsCheck::OK, 'MTA-STS announced.', $found, null, $why);
    }

    /**
     * @return list<string>
     */
    private function addresses(string $host): array
    {
        $ips = [];
        foreach ($this->records($host, \DNS_A) as $r) {
            $ips[] = $r['ip'];
        }
        foreach ($this->records($host, \DNS_AAAA) as $r) {
            $ips[] = $r['ipv6'];
        }

        return $ips;
    }

    /**
     * @return list<string>
     */
    private function txt(string $name): array
    {
        return array_map(static fn (array $r): string => implode('', $r['entries'] ?? [$r['txt'] ?? '']), $this->records($name, \DNS_TXT));
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function records(string $name, int $type): array
    {
        if (1 !== preg_match('/^[a-z0-9._-]{1,253}$/i', $name)) {
            return [];
        }
        $records = @dns_get_record($name, $type);

        return \is_array($records) ? $records : [];
    }
}
