<?php

declare(strict_types=1);

namespace App\Http\Controllers\Organizations;

use App\Actions\Audit\ExportAuditLog;
use App\Domain\Audit\AuditExportTooLarge;
use App\Enums\AuditAction;
use App\Enums\AuditActionGroup;
use App\Http\Controllers\Controller;
use App\Http\Requests\Organizations\AuditFilterRequest;
use App\Models\AuditEntry;
use App\Models\Organization;
use App\Models\User;
use App\Support\Audit\AuditHistory;
use App\Support\Tenancy\CurrentOrganization;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The organization's audit history and its CSV export (AUD-04).
 */
class AuditLogController extends Controller
{
    private const int PER_PAGE = 25;

    public function __construct(private readonly AuditHistory $history) {}

    public function index(AuditFilterRequest $request, Organization $organization): Response
    {
        Gate::authorize('viewAudit', $organization);

        $filters = $request->filters($organization);

        $page = $this->history->query($organization, $filters)
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        $grants = $this->history->supportGrantsOf($organization, $page->items());

        return Inertia::render('organizations/audit', [
            'entries' => [
                'data' => array_map(
                    fn (AuditEntry $entry): array => $this->history->present($entry, $organization->timezone, $grants),
                    $page->items(),
                ),
                'meta' => [
                    'current_page' => $page->currentPage(),
                    'last_page' => $page->lastPage(),
                    'per_page' => $page->perPage(),
                    'total' => $page->total(),
                    'from' => $page->firstItem(),
                    'to' => $page->lastItem(),
                    'prev_page_url' => $page->previousPageUrl(),
                    'next_page_url' => $page->nextPageUrl(),
                ],
            ],
            'filters' => $filters->toArray(),
            'options' => [
                'actors' => $this->history->actors($organization),
                'groups' => array_map(fn (AuditActionGroup $group) => [
                    'value' => $group->value,
                    'label' => __($group->label()),
                ], AuditActionGroup::forOrganizations()),
                'actions' => array_map(fn (AuditAction $action) => [
                    'value' => $action->value,
                    'label' => __($action->label()),
                    'group' => $action->group()->value,
                ], AuditAction::forOrganizations()),
            ],
            'maxExportRows' => (int) config('audit.export.max_rows'),
            'can' => [
                'export' => Gate::allows('exportAudit', $organization),
            ],
        ]);
    }

    public function export(AuditFilterRequest $request, Organization $organization, ExportAuditLog $exportAuditLog, CurrentOrganization $current): StreamedResponse
    {
        Gate::authorize('exportAudit', $organization);

        /** @var User $actor */
        $actor = $request->user();

        try {
            $export = $exportAuditLog->handle($actor, $organization, $request->filters($organization));
        } catch (AuditExportTooLarge $exception) {
            throw ValidationException::withMessages(['export' => __($exception->getMessage(), $exception->replacements())]);
        }

        // The file is written after the request's organization is cleared,
        // so writing selects it again.
        return response()->streamDownload(
            fn () => $current->runAs($organization, function () use ($export): void {
                $handle = fopen('php://output', 'w');

                if ($handle !== false) {
                    $export->write($handle);
                    fclose($handle);
                }
            }),
            $export->filename,
            ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'no-store'],
        );
    }
}
