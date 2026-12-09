<?php

declare(strict_types=1);

namespace App\Http\Requests\Attachments;

use App\Domain\Attachments\Contracts\Attachable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Foundation\Http\FormRequest;

// FR-RR-06, bukti FR-RT-03: lampiran hanya dapat ditambah selama data induknya boleh diubah.
class StoreAttachmentRequest extends FormRequest
{
    private (Attachable&Model)|null $resolved = null;

    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->owner()) ?? false;
    }

    public function owner(): Attachable&Model
    {
        if ($this->resolved === null) {
            $class = Relation::getMorphedModel((string) $this->route('type'));
            abort_if($class === null || ! is_subclass_of($class, Attachable::class), 404);

            /** @var Attachable&Model $owner */
            $owner = $class::query()->findOrFail((int) $this->route('id'));
            $this->resolved = $owner;
        }

        return $this->resolved;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        $extensions = implode(',', config('rms.attachments.extensions'));

        return [
            'file' => ['required', 'file', 'max:'.config('rms.attachments.max_kilobytes'), 'extensions:'.$extensions, 'mimes:'.$extensions],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.required' => __('risks.attachments.required'),
            'file.max' => __('risks.attachments.too_large'),
            'file.extensions' => __('risks.attachments.invalid_type'),
            'file.mimes' => __('risks.attachments.invalid_type'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['file' => __('risks.attachments.file')];
    }
}
