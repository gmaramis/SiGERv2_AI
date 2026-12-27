<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\MembatasiAkses;
use App\Http\Controllers\Controller;
use App\Models\Anggota;
use App\Models\TimeRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Database\QueryException;

class TimeRequestController extends Controller
{
    use MembatasiAkses;

    public function store(Request $request)
    {
        $this->batasiId($request, Anggota::class, 'create_time::request', 'id_anggota');

        $validator = Validator::make($request->all(), [
            'id_anggota' => ['required', 'exists:anggota,id'],
            'id_time' => ['required', 'exists:time,id']
        ]);

        if ($validator->fails()) {
            $response = [
                'code' => '2',
                'message' => $validator->errors()->first()
            ];
            return response()->json($response, 200);
        }

        try {
            $time_request = [
                'id_anggota' => $request->id_anggota,
                'id_time' => $request->id_time
            ];

            TimeRequest::create($time_request);

            $response = [
                'code' => '1',
                'status' => 'success',
                'message' => 'success'
            ];

            return response()->json($response, 201);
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
