<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\City;
use App\Models\Locality;
use App\Models\State;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

class LocationController extends Controller
{
    public function index(): View { Gate::authorize('access-admin-dashboard'); return view('admin.locations', ['states' => State::withCount('cities')->ordered()->paginate(25)]); }
    public function import(Request $request): RedirectResponse
    {
        Gate::authorize('access-admin-dashboard');
        $file = $request->validate(['file' => ['required', 'file', 'mimes:csv,txt', 'max:2048']])['file'];
        $handle = fopen($file->getRealPath(), 'rb'); $header = array_map(fn ($v) => Str::snake(trim((string) $v)), fgetcsv($handle) ?: []);
        if ($header !== ['state', 'state_iso', 'city', 'locality', 'pincode']) return back()->withErrors(['file' => 'CSV headers must be: state,state_iso,city,locality,pincode.']);
        $count = 0; $row = 1;
        while (($values = fgetcsv($handle)) !== false) { $row++; if (count($values) !== 5) return back()->withErrors(['file' => "Invalid CSV row {$row}."]); [$stateName, $iso, $cityName, $localityName, $pincode] = array_map('trim', $values); if (!preg_match('/^\d{6}$/', $pincode)) return back()->withErrors(['file' => "Invalid pincode on row {$row}."]); $state = State::firstOrCreate(['slug' => Str::slug($stateName)], ['name' => $stateName, 'iso_code' => strtoupper($iso)]); $city = City::firstOrCreate(['state_id' => $state->id, 'slug' => Str::slug($cityName)], ['name' => $cityName]); Locality::firstOrCreate(['city_id' => $city->id, 'slug' => Str::slug($localityName)], ['name' => $localityName, 'pincode' => $pincode]); $count++; }
        fclose($handle); AuditLog::recordSecurityEvent('admin.locations.imported', null, $request->user(), ['rows' => $count]); return back()->with('status', "Imported {$count} validated location rows.");
    }
}
