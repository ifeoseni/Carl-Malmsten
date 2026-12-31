<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;

/** A plain text message, with an optional attachment. */
class Notice extends Mailable
{
    public function __construct(public string $heading, public string $body, public ?string $file = null) {}

    public function build(): static
    {
        $this->subject($this->heading)->text('emails.notice');

        return $this->file ? $this->attach($this->file) : $this;
    }
}
