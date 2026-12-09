<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;

class AvatarRequest extends FormRequest
{
    public const int MAX_KILOBYTES = 1024;

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            // Format raster saja; SVG dapat memuat skrip.
            'photo' => ['required', 'file', 'mimes:png,jpg,jpeg', 'max:'.self::MAX_KILOBYTES, 'dimensions:max_width=4000,max_height=4000'],
        ];
    }

    public function attributes(): array
    {
        return ['photo' => __('auth.profile.fields.photo')];
    }

    public function photo(): UploadedFile
    {
        $photo = $this->file('photo');
        assert($photo instanceof UploadedFile);

        return $photo;
    }
}
