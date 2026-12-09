<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Users\Models\User;
use App\Http\Requests\Workflow\WorkflowTransitionRequest;
use App\Http\Workflow\WorkflowTransition;
use Illuminate\Http\RedirectResponse;

// FR-WF-02 untuk halaman Inertia; otorisasi dan pemilihan dokumen ada di WorkflowTransitionRequest.
class WorkflowController extends Controller
{
    public function __invoke(WorkflowTransitionRequest $request, WorkflowTransition $transition): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);

        $result = $transition->run($request->document(), $actor, $request->approvalAction(), $request->comment());

        return back()->with($result['ok'] ? 'status' : 'error', $result['message']);
    }
}
