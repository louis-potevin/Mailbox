<?php

declare(strict_types=1);

namespace App\Server;

use App\Repository\InstanceSettingsRepository;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

/**
 * Messages of the service itself (codes, alerts), from no-reply: by the mail
 * server agent, or through MAILER_DSN with an external provider.
 */
final readonly class ServiceMailer
{
    public function __construct(
        private MailServerAgent $agent,
        private MailerInterface $mailer,
        private InstanceSettingsRepository $instance,
        #[Autowire(param: 'mailbox.domain')] private string $domain,
        #[Autowire(env: 'MAILER_DSN')] private string $dsn,
    ) {
    }

    public function isConfigured(): bool
    {
        return $this->agent->isConfigured() || !str_starts_with($this->dsn, 'null:');
    }

    /**
     * @throws AgentException when it cannot be sent
     */
    public function send(string $to, string $subject, string $text): void
    {
        $name = $this->instance->current()->name;
        if ($this->agent->isConfigured()) {
            $this->agent->notify($to, $name, $subject, $text);

            return;
        }
        try {
            $email = new Email()->from(new Address('no-reply@'.$this->domain, $name))->to($to)->subject($subject)->text($text);
            $email->getHeaders()->addTextHeader('Auto-Submitted', 'auto-generated');
            $this->mailer->send($email);
        } catch (TransportExceptionInterface $e) {
            throw new AgentException($e->getMessage(), 0, $e);
        }
    }
}
