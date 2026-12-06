<?php

namespace App\Http\Controllers;

use App\Models\Egg;
use App\Models\IncubationSetting;
use App\Services\EggIncubationCalculator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class IncubationSettingController extends Controller
{
    public function index()
    {
        $settings = IncubationSetting::query()->orderBy('species')->get();
        $userOverrides = $settings->where('is_global', false)->keyBy('species');

        return view('incubation-settings.index', [
            'settings' => $settings
                ->reject(fn (IncubationSetting $setting): bool => $setting->is_global && $userOverrides->has($setting->species))
                ->values(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'species' => [
                'required',
                'string',
                'max:120',
                Rule::unique('incubation_settings', 'species')->where('user_id', Auth::id()),
            ],
            'minimum_days' => ['required', 'integer', 'min:1', 'max:100'],
            'maximum_days' => ['required', 'integer', 'min:1', 'max:100', 'gt:minimum_days'],
        ]);

        $setting = IncubationSetting::create($data);

        return $request->expectsJson()
            ? response()->json(['message' => __('Incubation setting added.'), 'setting' => $setting], 201)
            : redirect()->route('incubation-settings.index')->with('success', __('Incubation setting added.'));
    }

    public function update(Request $request, IncubationSetting $incubationSetting, EggIncubationCalculator $calculator)
    {
        $data = $request->validate([
            'minimum_days' => ['required', 'integer', 'min:1', 'max:100'],
            'maximum_days' => ['required', 'integer', 'min:1', 'max:100', 'gt:minimum_days'],
        ]);

        $setting = DB::transaction(function () use ($data, $incubationSetting, $calculator): IncubationSetting {
            $setting = IncubationSetting::query()->lockForUpdate()->findOrFail($incubationSetting->id);

            if ($setting->is_global) {
                $setting = IncubationSetting::query()
                    ->where('user_id', Auth::id())
                    ->where('species', $setting->species)
                    ->first() ?? new IncubationSetting(['species' => $setting->species]);
            }

            $setting->fill($data)->save();

            Egg::query()
                ->where('species', $setting->species)
                ->where('status', 'Incubating')
                ->lockForUpdate()
                ->get()
                ->each(function (Egg $egg) use ($calculator): void {
                    $egg->update($calculator->calculate(
                        $egg->species,
                        $egg->incubation_start_date->toDateString(),
                    ));
                });

            return $setting;
        });

        return $request->expectsJson()
            ? response()->json(['message' => __('Incubation setting updated.'), 'setting' => $setting])
            : redirect()->route('incubation-settings.index')->with('success', __('Incubation setting updated.'));
    }
}
