<?php

declare(strict_types=1);

namespace App\Central\Schools\Provisioning;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Invitation to a new school's first Super Admin (D-219), in Indonesian: the sign-in link on the school's primary
 * domain. Never carries the password; the Platform Admin who provisioned the school hands it over.
 */
final class SuperAdminInvitation extends Mailable
{
    public function __construct(
        public readonly string $schoolName,
        public readonly string $adminName,
        public readonly string $signInUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Akun Super Admin '.$this->schoolName.' sudah siap');
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.sekolah.undangan-super-admin');
    }
}
