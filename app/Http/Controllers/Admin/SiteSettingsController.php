<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\PlatformSetting;
use App\Services\PublicCacheService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class SiteSettingsController extends Controller
{
    private const KEYS = [
        'platform.name',
        'platform.tagline',
        'platform.support_email',
        'platform.support_phone',
        'platform.logo_path',
    ];

    public function edit(): View
    {
        $stored = PlatformSetting::query()->whereIn('key', self::KEYS)->pluck('value', 'key');

        return view('admin.settings', [
            'settings' => [
                'name' => $stored->get('platform.name', config('helpconnect.platform.name')),
                'tagline' => $stored->get('platform.tagline', config('helpconnect.platform.tagline')),
                'support_email' => $stored->get('platform.support_email', config('helpconnect.platform.support_email')),
                'support_phone' => $stored->get('platform.support_phone', config('helpconnect.platform.support_phone')),
                'logo_path' => $stored->get('platform.logo_path'),
            ],
        ]);
    }

    public function update(Request $request, PublicCacheService $publicCache): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'tagline' => ['required', 'string', 'max:180'],
            'support_email' => ['nullable', 'email', 'max:255'],
            'support_phone' => ['nullable', 'string', 'max:40'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'remove_logo' => ['nullable', 'boolean'],
        ]);

        $old = PlatformSetting::query()->whereIn('key', self::KEYS)->pluck('value', 'key');
        $oldLogo = $old->get('platform.logo_path');
        $newLogo = $request->file('logo')?->storePublicly('site', 'public');
        $logoPath = $newLogo ?: ($request->boolean('remove_logo') ? null : $oldLogo);

        $values = [
            'platform.name' => $data['name'],
            'platform.tagline' => $data['tagline'],
            'platform.support_email' => $data['support_email'] ?? '',
            'platform.support_phone' => $data['support_phone'] ?? '',
            'platform.logo_path' => $logoPath ?? '',
        ];
        $nameSetting = null;

        try {
            DB::transaction(function () use ($values, $request, &$nameSetting): void {
                foreach ($values as $key => $value) {
                    $setting = PlatformSetting::query()->updateOrCreate(
                        ['key' => $key],
                        [
                            'group' => 'platform',
                            'value' => $value,
                            'value_type' => 'string',
                            'description' => match ($key) {
                                'platform.name' => 'Public platform display name.',
                                'platform.tagline' => 'Public platform tagline and default description.',
                                'platform.support_email' => 'Public support email address.',
                                'platform.support_phone' => 'Public support phone number.',
                                default => 'Public site logo image path.',
                            },
                            'is_public' => true,
                            'updated_by' => $request->user()->id,
                        ],
                    );
                    if ($key === 'platform.name') $nameSetting = $setting;
                }

                AuditLog::record('platform.settings.updated', $nameSetting, $request->user(), null, [
                    'name' => $values['platform.name'],
                    'tagline' => $values['platform.tagline'],
                    'logo_updated' => $values['platform.logo_path'] !== '',
                ]);
            });
        } catch (\Throwable $exception) {
            if ($newLogo) Storage::disk('public')->delete($newLogo);
            throw $exception;
        }

        if ($oldLogo && $oldLogo !== $logoPath) Storage::disk('public')->delete($oldLogo);
        $publicCache->flush();

        return back()->with('status', 'Site settings updated.');
    }
}
