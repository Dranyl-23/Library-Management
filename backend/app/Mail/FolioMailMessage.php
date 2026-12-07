<?php

namespace App\Mail;

use Illuminate\Notifications\Messages\MailMessage;

/**
 * Branded extension of Laravel's MailMessage that supplies structured
 * Folio editorial metadata (eyebrow pill, hidden inbox preheader, and
 * key-value summary cards) to the unified Folio email layout.
 */
class FolioMailMessage extends MailMessage
{
    public static function make(): self
    {
        return new self;
    }

    public function eyebrow(string $label): self
    {
        $this->viewData['eyebrow'] = $label;

        return $this;
    }

    public function preheader(string $text): self
    {
        $this->viewData['preheader'] = $text;

        return $this;
    }

    /**
     * Add a structured key-value row to the email's summary metadata card.
     */
    public function detail(string $label, string|int|null $value): self
    {
        if ($value === null || trim((string) $value) === '') {
            return $this;
        }

        $details = $this->viewData['details'] ?? [];
        $details[] = [
            'label' => $label,
            'value' => (string) $value,
        ];
        $this->viewData['details'] = $details;

        return $this;
    }

    /**
     * Add a subtle bordered callout note (e.g. librarian desk notes or security reminder).
     */
    public function callout(?string $title, ?string $body): self
    {
        if ($body === null || trim($body) === '') {
            return $this;
        }

        $this->viewData['callout'] = [
            'title' => $title,
            'body' => trim($body),
        ];

        return $this;
    }
}
