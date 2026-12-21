<?php

namespace Modules\Contact\Http\Controllers;

use Modules\Contact\Entities\Appointment;

class AppointmentController
{
    public function create()
    {
        return view('storefront::public.appointments.create');
    }


    public function store()
    {
        $data = request()->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'regex:/^(?:\+?88)?01[3-9]\d{8}$/'],
            'email' => ['nullable', 'email', 'max:150'],
            'concern' => ['required', 'string', 'max:1000'],
            'preferred_at' => ['required', 'date', 'after:now'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $data['photo'] = request()->hasFile('photo') ? request()->file('photo')->store('appointments', 'public') : null;

        $appointment = Appointment::create($data);

        return redirect()->route('appointments.create')
            ->with('success', trans('contact::appointments.requested', ['ref' => $appointment->id]));
    }
}
