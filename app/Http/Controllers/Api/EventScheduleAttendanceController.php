<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\MembatasiAkses;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\EventRegistration;
use App\Models\EventScheduleAttendance;
use Illuminate\Support\Facades\Validator;
use Illuminate\Database\QueryException;

class EventScheduleAttendanceController extends Controller
{
    use MembatasiAkses;

    public function store(Request $request)
    {
        $this->wajibIzin($request, 'create_event::schedule::attendance');

        $validator = Validator::make($request->all(), [
            'event_schedule_id' => ['required', 'integer', 'exists:event_schedules,id'],
            'qrcode' => ['required', 'string']
        ]);

        if ($validator->fails()) {
            $response = [
                'status' => false,
                'message' => $validator->errors()->first()
            ];
            return response()->json($response, 200);
        }

        try {

            $eventRegistration = EventRegistration::where('qrcode', $request->qrcode)
                ->first();

            if ($eventRegistration) {
                $eventRegistrationId = $eventRegistration->id;

                $attendance = [
                    'event_schedule_id' => $request->event_schedule_id,
                    'event_registration_id' => $eventRegistrationId,
                    'attendance_date' => date('Y-m-d'),
                    'attendance_time' => date('H:i:s')
                ];

                EventScheduleAttendance::create($attendance);

                $response = [
                    'status' => true,
                    'message' => 'success'
                ];

                return response()->json($response, 201);
            } else {
                $response = [
                    'status' => false,
                    'message' => 'Invalid QRCode'
                ];
                return response()->json($response, 200);
            }
        } catch (QueryException $e) {
            $error = "";
            if (is_array($e->errorInfo)) {
                foreach ($e->errorInfo as $f) {
                    $error .= $f . " ";
                }
            } else {
                $error = $e->errorInfo;
            }
            $response = [
                'code' => '2',
                'status' => false,
                'message' => 'Failed. ' . $error
            ];
            return response()->json($response);
        }
    }
}
