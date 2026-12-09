<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Attachments\Actions\DeleteAttachmentAction;
use App\Domain\Attachments\Actions\StoreAttachmentAction;
use App\Domain\Attachments\Exceptions\InvalidAttachmentContentException;
use App\Domain\Attachments\Models\Attachment;
use App\Domain\Users\Models\User;
use App\Http\Requests\Attachments\StoreAttachmentRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttachmentController extends Controller
{
    // FR-RR-06, bukti FR-RT-03: lampiran hanya dapat ditambah selama data induknya boleh diubah.
    public function store(StoreAttachmentRequest $request, StoreAttachmentAction $storeAttachment): RedirectResponse
    {
        $owner = $request->owner();

        $max = (int) config('rms.attachments.max_per_record');
        if ($owner->attachments()->count() >= $max) {
            return back()->withErrors(['file' => __('risks.attachments.limit', ['max' => $max])]);
        }

        $user = $request->user();
        abort_unless($user instanceof User, 403);

        /** @var UploadedFile $file */
        $file = $request->file('file');

        try {
            $attachment = $storeAttachment->execute($owner, $file, $user);
        } catch (InvalidAttachmentContentException) {
            return back()->withErrors(['file' => __('risks.attachments.invalid_content')]);
        }

        return back()->with('status', __('risks.attachments.uploaded', ['name' => $attachment->original_name]));
    }

    public function destroy(Attachment $attachment, DeleteAttachmentAction $deleteAttachment): RedirectResponse
    {
        Gate::authorize('delete', $attachment);

        $deleteAttachment->execute($attachment);

        return back()->with('status', __('risks.attachments.deleted', ['name' => $attachment->original_name]));
    }

    // Selalu sebagai unduhan dengan nosniff, sehingga file tidak pernah dirender browser di origin aplikasi.
    public function download(Attachment $attachment): StreamedResponse
    {
        Gate::authorize('view', $attachment);

        $disk = Storage::disk($attachment->disk);
        abort_unless($disk->exists($attachment->path), 404);

        return $disk->download($attachment->path, $attachment->original_name, [
            'Content-Type' => $attachment->mime_type,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
