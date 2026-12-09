<?php

declare(strict_types=1);

namespace App\Domain\MasterData\Actions;

use Illuminate\Database\Eloquent\Model;

// Satu action untuk tambah dan ubah templat pustaka (FR-MD-06); templat tidak dirujuk data lain sehingga tidak ada cek pemakaian.
class SaveLibraryTemplateAction
{
    /**
     * @template TModel of Model
     *
     * @param  TModel  $template
     * @param  array<string, mixed>  $attributes
     * @return TModel
     */
    public function execute(Model $template, array $attributes): Model
    {
        $template->fill($attributes)->save();

        return $template;
    }
}
