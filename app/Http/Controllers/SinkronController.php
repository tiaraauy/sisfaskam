<?php

namespace App\Http\Controllers;

use App\Services\SinkronService;
use Illuminate\Http\Request;

class SinkronController extends Controller
{
    public function __invoke(Request $request, SinkronService $sinkron)
    {
        return response()->json($sinkron->status($request->user()))
            ->header('Cache-Control', 'no-store');
    }
}
