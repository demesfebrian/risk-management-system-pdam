<?php

declare(strict_types=1);

namespace App\Http\Requests\MasterData;

use App\Domain\MasterData\Models\AppSetting;
use App\Domain\Notifications\Support\NotificationTemplateCatalog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

// FR-NT-02: teks notifikasi buatan Risk Admin. Nama field memakai tanda hubung karena titik berarti kedalaman array di aturan validasi.
class NotificationTemplatesRequest extends FormRequest
{
    public static function key(string $field): string
    {
        return str_replace('.', '-', $field);
    }

    public function authorize(): bool
    {
        return $this->user()?->can('update', AppSetting::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = ['texts' => ['required', 'array']];

        foreach (NotificationTemplateCatalog::fields() as $field) {
            $rules['texts.'.self::key($field)] = ['nullable', 'string', 'max:'.NotificationTemplateCatalog::maxLength($field)];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        $attributes = [];

        foreach (NotificationTemplateCatalog::fields() as $field) {
            [$template, $part] = [substr($field, 0, (int) strrpos($field, '.')), substr($field, (int) strrpos($field, '.') + 1)];
            $attributes['texts.'.self::key($field)] = __('master-data.notifications.templates.names.'.str_replace('.', '_', $template))
                .' ('.__('master-data.notifications.templates.'.$part.'_field').')';
        }

        return $attributes;
    }

    /**
     * @return list<callable>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            foreach (NotificationTemplateCatalog::fields() as $field) {
                $text = $this->input('texts.'.self::key($field));

                if (! is_string($text) || preg_match_all('/(?<![\w:]):([a-z_]+)/', $text, $found) === 0) {
                    continue;
                }

                $unknown = array_values(array_diff(array_unique($found[1]), NotificationTemplateCatalog::placeholders($field)));

                if ($unknown !== []) {
                    $validator->errors()->add('texts.'.self::key($field), __('master-data.notifications.errors.unknown_placeholder', [
                        'attribute' => $validator->customAttributes['texts.'.self::key($field)] ?? $field,
                        'placeholders' => ':'.implode(', :', $unknown),
                    ]));
                }
            }
        }];
    }

    /**
     * @return array<string, string|null>
     */
    public function texts(): array
    {
        $texts = [];

        foreach (NotificationTemplateCatalog::fields() as $field) {
            $value = $this->validated('texts.'.self::key($field));
            $texts[$field] = is_string($value) ? $value : null;
        }

        return $texts;
    }
}
