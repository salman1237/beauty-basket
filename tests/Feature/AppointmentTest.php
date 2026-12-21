<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Mail;
use Modules\Contact\Entities\Appointment;

uses(Tests\TestCase::class, DatabaseTransactions::class);

function newAppointment(array $o = []): Appointment
{
    return Appointment::create($o + [
        'name' => 'Test Visitor', 'phone' => '01712345678', 'email' => 'visitor@example.test',
        'concern' => 'Acne', 'preferred_at' => now()->addDays(2),
    ]);
}

it('records the confirmation timestamp only when an email exists', function () {
    Mail::fake();

    $with = newAppointment();
    $with->setStatus(Appointment::CONFIRMED);
    expect($with->fresh()->confirmation_sent_at)->not->toBeNull();

    $without = newAppointment(['email' => null]);
    $without->setStatus(Appointment::CONFIRMED);
    expect($without->fresh()->confirmation_sent_at)->toBeNull();

    $canceled = newAppointment();
    $canceled->setStatus(Appointment::CANCELED);
    expect($canceled->fresh()->confirmation_sent_at)->toBeNull();
});
