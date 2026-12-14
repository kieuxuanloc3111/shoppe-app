<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Country;
use Illuminate\Http\Request;

class CountryController extends Controller
{
    public function index()
    {
        return view('admin.country.index', ['countries' => Country::orderBy('name')->get()]);
    }

    public function create()
    {
        return view('admin.country.form', ['country' => null]);
    }

    public function store(Request $request)
    {
        $request->validate(['name' => 'required|string|max:255'], [], ['name' => 'tên quốc gia']);
        Country::create(['name' => $request->name]);

        return redirect()->route('admin.country.index')->with('success', 'Đã thêm quốc gia.');
    }

    public function edit($id)
    {
        return view('admin.country.form', ['country' => Country::findOrFail($id)]);
    }

    public function update(Request $request, $id)
    {
        $request->validate(['name' => 'required|string|max:255'], [], ['name' => 'tên quốc gia']);
        Country::findOrFail($id)->update(['name' => $request->name]);

        return redirect()->route('admin.country.index')->with('success', 'Đã lưu quốc gia.');
    }

    public function destroy($id)
    {
        $country = Country::findOrFail($id);
        $country->delete();

        return redirect()->route('admin.country.index')->with('success', "Đã xóa quốc gia \"{$country->name}\".");
    }
}
