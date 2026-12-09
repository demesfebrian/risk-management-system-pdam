<?php

declare(strict_types=1);

namespace App\Http\Controllers\MasterData;

use App\Domain\MasterData\Actions\ResetBrandingAction;
use App\Domain\MasterData\Actions\UpdateBrandingAction;
use App\Domain\MasterData\Models\AppSetting;
use App\Domain\MasterData\Support\Branding;
use App\Domain\MasterData\Support\ColorContrast;
use App\Domain\Users\Models\User;
use App\Http\Controllers\Controller;
use App\Http\Inertia\Translations;
use App\Http\Presenters\MasterDataTabs;
use App\Http\Requests\MasterData\BrandingRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

// OSR-09: identitas organisasi (nama, logo, warna utama) diatur dari aplikasi.
class BrandingController extends Controller
{
    public function edit(Request $request): Response
    {
        Gate::authorize('viewAny', AppSetting::class);
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $branding = Branding::current();

        return Inertia::render('master-data/branding', [
            'pageTranslations' => Translations::groups(['master-data']),
            'masterDataTabs' => MasterDataTabs::for($request),
            'branding' => [
                'name' => $branding->name,
                'shortName' => $branding->shortName,
                'primaryColor' => $branding->primaryColor,
                'logoUrl' => $branding->logoPath === null ? null : route('branding.logo', ['v' => $branding->logoVersion]),
            ],
            'defaults' => [
                'name' => (string) config('rms.organization.name'),
                'shortName' => (string) config('rms.organization.short_name'),
            ],
            'limits' => ['logoKilobytes' => BrandingRequest::LOGO_MAX_KILOBYTES, 'minContrast' => ColorContrast::MIN_AGAINST_WHITE],
            'can' => ['update' => $user->can('update', AppSetting::class)],
            'urls' => ['update' => route('master-data.branding.update'), 'reset' => route('master-data.branding.reset')],
        ]);
    }

    public function update(BrandingRequest $request, UpdateBrandingAction $updateBranding): RedirectResponse
    {
        $updateBranding->execute(
            trim($request->string('name')->toString()),
            trim($request->string('short_name')->toString()),
            $request->primaryColor(),
            $request->logo(),
            $request->boolean('remove_logo'),
        );

        return back()->with('status', __('master-data.branding.flash.saved'));
    }

    public function reset(ResetBrandingAction $resetBranding): RedirectResponse
    {
        Gate::authorize('update', AppSetting::class);

        $resetBranding->execute();

        return back()->with('status', __('master-data.branding.flash.reset'));
    }

    // Logo tampil di halaman login, jadi route ini publik; hanya file logo yang tersimpan yang bisa dibaca.
    public function logo(): StreamedResponse
    {
        $path = Branding::current()->logoPath;
        $disk = Storage::disk(UpdateBrandingAction::DISK);
        abort_if($path === null || ! $disk->exists($path), 404);

        return $disk->response($path, null, [
            'Cache-Control' => 'public, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
