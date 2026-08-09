<?php

namespace App\Http\Controllers;

use App\Models\Progress;
use Illuminate\Http\Request;

class ProgressController extends Controller
{
    public function index()
    {
        return response()->json(["success" => true, "progress" => Progress::all()]);
    }

    public function show($id)
    {
        $progress = Progress::find($id);
        if (!$progress) return response()->json(["success" => false, "message" => "Not found"], 404);
        return response()->json(["success" => true, "progress" => $progress]);
    }

    public function store(Request $request)
    {
        $progress = Progress::create($request->all());
        return response()->json(["success" => true, "progress" => $progress], 201);
    }

    public function update(Request $request, $id)
    {
        $progress = Progress::find($id);
        if (!$progress) return response()->json(["success" => false, "message" => "Not found"], 404);
        $progress->update($request->all());
        return response()->json(["success" => true, "progress" => $progress]);
    }

    public function destroy($id)
    {
        $progress = Progress::find($id);
        if (!$progress) return response()->json(["success" => false, "message" => "Not found"], 404);
        $progress->delete();
        return response()->json(["success" => true]);
    }
}
