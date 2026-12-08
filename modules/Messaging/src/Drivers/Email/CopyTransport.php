<?php

declare(strict_types=1);

namespace Wurk\Messaging\Drivers\Email;

use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Throwable;

/**
 * Sprint 100 (test servers): every email goes through the switched-on provider AND a copy goes to the server's own
 * mailbox (Mailpit), so testers can read every email — including ones to made-up addresses the provider refuses.
 *
 * When the copy arrives, a refusal by the provider is reported (Watchtower) instead of stopping what the person was
 * doing. When the copy fails too, the provider's error stands, as it would without the copy.
 */
final class CopyTransport extends AbstractTransport
{
    public function __construct(private readonly TransportInterface $primary, private readonly TransportInterface $copy)
    {
        parent::__construct();
    }

    public function __toString(): string
    {
        return 'copy('.$this->primary.', '.$this->copy.')';
    }

    protected function doSend(SentMessage $message): void
    {
        $original = $message->getOriginalMessage();
        $envelope = $message->getEnvelope();
        $failed = null;
        try {
            $this->primary->send($original, $envelope);
        } catch (Throwable $e) {
            $failed = $e;
        }
        try {
            $this->copy->send($original, $envelope);
        } catch (Throwable $e) {
            report($e);
            if ($failed !== null) {
                throw $failed instanceof TransportException ? $failed : new TransportException($failed->getMessage(), 0, $failed);
            }

            return;
        }
        if ($failed !== null) {
            report($failed); // the copy is in the mailbox; the provider's refusal is told to Watchtower
        }
    }
}
