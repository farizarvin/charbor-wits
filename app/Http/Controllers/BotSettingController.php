<?php

namespace App\Http\Controllers;

use App\Models\BotSetting;
use Illuminate\Http\Request;

class BotSettingController extends Controller
{
    public function index()
    {
        $settings = BotSetting::forUser(auth()->id())->pluck('value', 'key');
        return response()->json($settings);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'settings' => 'required|array',
        ]);

        $userId = auth()->id();
        foreach ($validated['settings'] as $key => $value) {
            BotSetting::setForUser($userId, $key, $value);
        }

        return response()->json(['message' => 'Settings updated successfully']);
    }
}
