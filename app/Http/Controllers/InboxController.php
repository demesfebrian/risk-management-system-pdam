<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Users\Models\User;
use App\Domain\Workflow\Support\WorkflowInbox;
use App\Http\Inertia\Translations;
use App\Http\Presenters\Present;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

// FR-WF-04: kotak tugas persetujuan dan data yang dikembalikan.
class InboxController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return Inertia::render('workflow/inbox', [
            'pageTranslations' => Translations::groups(['workflow']),
            'awaiting' => $this->rows(WorkflowInbox::awaiting($user)),
            'opinions' => $this->rows(WorkflowInbox::opinions($user)),
            'returned' => $this->rows(WorkflowInbox::returned($user)),
        ]);
    }

    /**
     * @param  Collection<int, array{type: string, key: string, title: string, unit: string, url: string, since: Carbon}>  $rows
     * @return list<array{key: string, type: string, title: string, unit: string, href: string, since: ?string}>
     */
    private function rows(Collection $rows): array
    {
        return $rows->map(fn (array $row): array => [
            'key' => $row['key'],
            'type' => __('workflow.inbox.types.'.$row['type']),
            'title' => $row['title'],
            'unit' => $row['unit'],
            'href' => $row['url'],
            'since' => Present::dateTime($row['since']),
        ])->values()->all();
    }
}
