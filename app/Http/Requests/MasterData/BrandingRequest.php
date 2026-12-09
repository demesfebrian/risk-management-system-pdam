<?php

declare(strict_types=1);

namespace App\Http\Requests\MasterData;

use App\Domain\MasterData\Models\AppSetting;
use App\Domain\MasterData\Support\ColorContrast;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;

// OSR-09: nama, logo, dan warna utama organisasi.
class BrandingRequest extends FormRequest
{
    public const int LOGO_MAX_KILOBYTES = 512;

    public function authorize(): bool
    {
        return $this->user()?->can('update', AppSetting::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'short_name' => ['required', 'string', 'max:20'],
            'primary_color' => [
                'nullable', 'bail', 'regex:/^#[0-9A-Fa-f]{6}$/',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (is_string($value) && ColorContrast::againstWhite($value) < ColorContrast::MIN_AGAINST_WHITE) {
                        $fail(__('master-data.branding.errors.low_contrast'));
                    }
                },
            ],
            // SVG sengaja tidak diizinkan karena dapat memuat skrip.
            'logo' => ['nullable', 'file', 'mimes:png,jpg,jpeg', 'max:'.self::LOGO_MAX_KILOBYTES],
            'remove_logo' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => __('master-data.branding.fields.name'),
            'short_name' => __('master-data.branding.fields.short_name'),
            'primary_color' => __('master-data.branding.fields.primary_color'),
            'logo' => __('master-data.branding.fields.logo'),
        ];
    }

    public function logo(): ?UploadedFile
    {
        $logo = $this->file('logo');

        return $logo instanceof UploadedFile ? $logo : null;
    }

    public function primaryColor(): ?string
    {
        $color = $this->validated('primary_color');

        return is_string($color) && $color !== '' ? $color : null;
    }
}
