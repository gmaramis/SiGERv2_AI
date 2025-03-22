<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\EventSchedule;
use Illuminate\Http\Request;

class EventScheduleController extends Controller
{
    public function index(Request $request)
    {
        $items = EventSchedule::with('event')->where(function ($query) use ($request) {
            return $request->input('id') ?
                $query->where('event_id', $request->input('id')) : '';
        })->where(function ($query) use ($request) {
            return $request->input('query') ?
                $query->where('name', $request->input('query')) : '';
        })->orderBy('id', 'asc')
            ->skip($request->input('start') ?? 0)
            ->take($request->input('limit') ?? 10)
            ->get();

        $response = [
            'code' => 1,
            'message' => 'Sukses',
            'event_schedules' => $items->toArray()
        ];
        return response()->json($response, 200);
    }
}
