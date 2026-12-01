<?php

namespace App\Mail\AccessManagement;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class EmployeeInvitationMail extends Mailable
{
    public function __construct(
        public readonly string $employeeName,
        public readonly string $employeeEmail,
        public readonly string $invitationUrl,
        public readonly string $expiresAt
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Your Employee Invitation | IVISION'
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.access-management.employee-invitation'
        );
    }

    public function attachments(): array
    {
        return [];
    }
}