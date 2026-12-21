<?php

namespace Modules\Contact\Http\Controllers\Admin;

use Modules\Contact\Entities\Appointment;

class AppointmentController
{
    public function index()
    {
        $appointments = Appointment::orderByRaw("status = 'pending' desc")->orderBy('preferred_at')->paginate(20);

        return view('contact::admin.appointments.index', compact('appointments'));
    }


    public function update(int $id)
    {
        $data = request()->validate([
            'status' => ['required', 'in:' . implode(',', Appointment::STATUSES)],
            'admin_note' => ['nullable', 'string', 'max:500'],
        ]);

        Appointment::findOrFail($id)->setStatus($data['status'], $data['admin_note'] ?? null);

        return back()->withSuccess(trans('contact::appointments.updated'));
    }
}
