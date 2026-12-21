<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\MembershipPlanResource;
use App\Models\MembershipPlan;

class MembershipPlanController extends Controller
{
    public function index()
    {
        return response()->json([
            'success' => true,
            'message' => 'Daftar paket membership berhasil diambil.',
            'data' => MembershipPlanResource::collection(MembershipPlan::orderBy('harga')->get()),
        ]);
    }
}
