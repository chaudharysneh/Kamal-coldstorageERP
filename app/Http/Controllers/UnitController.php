<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class UnitController extends Controller
{
   public function unit_list(Request $request)
    {
        return view('unit/unitlist');
    }

    public function view_unit($id)
    {
        $unit = \App\Models\Unit::find($id);
        if (! $unit) {
            return redirect()->route('unit.list')->with('error', 'Unit not found.');
        }

        return view('unit.view', compact('unit'));
    }
}
