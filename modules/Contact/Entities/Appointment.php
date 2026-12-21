<?php

namespace Modules\Contact\Entities;

use Illuminate\Support\Facades\Mail;
use Modules\Support\Eloquent\Model;

class Appointment extends Model
{
    const PENDING = 'pending';
    const CONFIRMED = 'confirmed';
    const CANCELED = 'canceled';

    const STATUSES = [self::PENDING, self::CONFIRMED, self::CANCELED];

    protected $fillable = ['name', 'phone', 'email', 'concern', 'preferred_at', 'photo', 'status', 'admin_note', 'confirmation_sent_at'];

    protected $casts = ['preferred_at' => 'datetime', 'confirmation_sent_at' => 'datetime'];


    /** Change the status; confirming also emails the visitor once (when they gave an email). */
    public function setStatus(string $status, ?string $note = null): void
    {
        $this->update(['status' => $status, 'admin_note' => $note]);

        if ($status === self::CONFIRMED && $this->email && ! $this->confirmation_sent_at) {
            $this->sendConfirmation();
        }
    }


    /** Mail may be unconfigured; never let that break the admin action. Returns whether it was sent. */
    public function sendConfirmation(): bool
    {
        try {
            $this->deliverConfirmation();
        } catch (\Throwable $e) {
            report($e);

            return false;
        }

        $this->update(['confirmation_sent_at' => now()]);

        return true;
    }


    private function deliverConfirmation(): void
    {
        Mail::raw(
            trans('contact::appointments.confirmation_body', [
                'name' => $this->name,
                'when' => $this->preferred_at->format('d M Y, h:i A'),
                'ref' => $this->id,
            ]),
            fn ($m) => $m->subject(trans('contact::appointments.confirmation_subject'))->to($this->email)
        );
    }
}
