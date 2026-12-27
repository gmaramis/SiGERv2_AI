<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\MembatasiAkses;
use App\Http\Controllers\Controller;
use App\Models\AttendancePb;
use App\Models\AttendanceType;
use App\Models\NewCommers;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;

class AttendancePbController extends Controller
{
    use MembatasiAkses;

    public function index(Request $request)
    {
        $this->batasiId($request, NewCommers::class, 'view_any_attendance::pb');

        $items = AttendancePb::with('anggota', 'attendance_type')
            ->where(function ($query) use ($request) {
                return $request->input('id') ?
                    $query->where('id_anggota', $request->input('id')) : '';
            })->where(function ($query) use ($request) {
                return $request->input('query') ?
                    $query->where('attendance_date', 'LIKE', '%' . $request->input('query') . '%') : '';
            })->orderBy('id', 'desc')
            ->skip($request->input('start') ?? 0)
            ->take($request->input('limit') ?? 10)
            ->get();

        $response = [
            'code' => 1,
            'message' => 'Sukses',
            'attendances' => $items->toArray()
        ];
        return response()->json($response, 200);
    }

    public function statistik(Request $request)
    {
        $this->batasiId($request, NewCommers::class, 'view_any_attendance::pb');

        try {
            $id = $request->id ?? null;
            $items = AttendancePb::selectRaw('count(*) as count, attendance_pb.id_attendance_type, attendance_types.name')
                ->join('attendance_types', 'attendance_pb.id_attendance_type', '=', 'attendance_types.id')
                ->where('attendance_pb.id_anggota', $id)
                ->whereMonth('attendance_pb.created_at', date('m'))
                ->groupBy('attendance_pb.id_attendance_type')
                ->get();
            $arr = [];

            foreach ($items as $item) {
                if ($item->id_attendance_type == 46)
                    $rating = 20 / $item->count;
                else
                    $rating = 4 / $item->count;

                $arr[] = [
                    'count' => $rating,
                    'name' => $item->name,
                ];
            }

            $response = [
                'status' => true,
                'statistik' => $arr
            ];
            return response()->json($response, 200);
        } catch (\Throwable $th) {
            $response = [
                'status' => false,
                'message' => $th->getMessage()
            ];
            return response()->json($response, 200);
        }
    }
}
