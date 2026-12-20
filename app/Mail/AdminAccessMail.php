<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Admin access email (19 Dec 2026), sent from config('mail.admin_from').
 *
 * $kind:
 *   welcome     -- new admin: role, permissions, Admin ID, password, sign-in link
 *   updated     -- role and/or password changed, or account re-activated
 *   deactivated -- admin access switched off
 *
 * $a keys: name, username, role, permissions (list of [group, name, description]),
 *          password (string|null, only when one was set), changes (list of strings),
 *          login_url, set_by (name of the admin who made the change)
 */
class AdminAccessMail extends Mailable
{
    public function __construct(public string $kind, public array $a)
    {
    }

    public function envelope(): Envelope
    {
        $subject = match ($this->kind) {
            'welcome' => "You've been given {$this->a['role']} access to WeGrowTogetherr",
            'deactivated' => 'Your WeGrowTogetherr admin access has been switched off',
            default => 'Your WeGrowTogetherr admin access has been updated',
        };

        return new Envelope(
            from: new Address(config('mail.admin_from.address'), config('mail.admin_from.name')),
            replyTo: [new Address(config('mail.admin_from.address'), config('mail.admin_from.name'))],
            subject: $subject,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.admin-access',
            text: 'emails.admin-access-text',
            with: ['kind' => $this->kind, 'a' => $this->a],
        );
    }
}
