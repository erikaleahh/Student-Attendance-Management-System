<?php

namespace App\Mail;

use Illuminate\Support\Facades\Http;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\MessageConverter;

class BrevoTransport extends AbstractTransport
{
    public function __construct(private readonly string $apiKey)
    {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        $email = MessageConverter::toEmail($message->getOriginalMessage());
        $from = $email->getFrom()[0] ?? null;

        $payload = array_filter([
            'sender' => $from ? $this->formatAddress($from) : null,
            'to' => array_map($this->formatAddress(...), $email->getTo()),
            'cc' => array_map($this->formatAddress(...), $email->getCc()),
            'bcc' => array_map($this->formatAddress(...), $email->getBcc()),
            'replyTo' => ($email->getReplyTo()[0] ?? null) ? $this->formatAddress($email->getReplyTo()[0]) : null,
            'subject' => $email->getSubject(),
            'htmlContent' => $email->getHtmlBody(),
            'textContent' => $email->getTextBody(),
        ], fn ($v) => $v !== null && $v !== []);

        Http::timeout(10)
            ->withHeaders([
                'api-key' => $this->apiKey,
                'accept' => 'application/json',
            ])
            ->post('https://api.brevo.com/v3/smtp/email', $payload)
            ->throw();
    }

    /**
     * @return array{email: string, name?: string}
     */
    private function formatAddress(Address $address): array
    {
        $item = ['email' => $address->getAddress()];
        if ($address->getName() !== '') {
            $item['name'] = $address->getName();
        }

        return $item;
    }

    public function __toString(): string
    {
        return 'brevo';
    }
}
