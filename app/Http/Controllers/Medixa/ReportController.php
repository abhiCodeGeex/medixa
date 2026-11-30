<?php

namespace App\Http\Controllers\Medixa;

use App\Http\Controllers\Controller;
use App\Models\Medixa\AccessLog;
use App\Models\Medixa\Participant;
use App\Models\Medixa\ParticipantAccess;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Audit log reports, limited to participants the user manages (level >= manage_level). */
class ReportController extends Controller
{
    /** Actions counted as "edits" in the 7-day summary (ASSUMPTION). */
    public const EDIT_ACTIONS = ['edit_section', 'participant_updated', 'id_changed', 'care_note_added'];

    public function index(Request $request): View
    {
        $managedIds = $this->managedIds($request->user());
        $filters = $this->filters($request, $managedIds);

        $logs = $this->query($managedIds, $filters)
            ->with(['participant', 'user'])
            ->paginate(25)
            ->withQueryString();

        $since = now()->subDays(7);
        $recent = fn () => AccessLog::query()->whereIn('participant_id', $managedIds)->where('created_at', '>=', $since);

        return view('medixa.reports.index', [
            'logs' => $logs,
            'filters' => $filters,
            'participants' => Participant::query()->whereIn('id', $managedIds)->orderBy('first_name')->orderBy('last_name')->get(),
            'actions' => AccessLog::query()->whereIn('participant_id', $managedIds)->distinct()->orderBy('action')->pluck('action'),
            'summary' => [
                'scans' => $recent()->where('action', 'scan')->count(),
                'emergency' => $recent()->where('action', 'emergency_view')->count(),
                'edits' => $recent()->whereIn('action', self::EDIT_ACTIONS)->count(),
            ],
            'hasManaged' => $managedIds !== [],
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $managedIds = $this->managedIds($request->user());
        $filters = $this->filters($request, $managedIds);
        $query = $this->query($managedIds, $filters)->with(['participant', 'user']);

        return response()->streamDownload(function () use ($query): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Time', 'Participant', 'User', 'Action', 'Method', 'Section', 'Detail', 'IP']);
            $query->chunk(500, function ($logs) use ($out): void {
                foreach ($logs as $log) {
                    fputcsv($out, array_map([self::class, 'csvSafe'], [
                        $log->created_at?->toDateTimeString(),
                        $log->participant?->full_name,
                        $log->user?->name ?? 'Public scan',
                        $log->action,
                        $log->method,
                        $log->section_key ? (config('medixa.sections.'.$log->section_key.'.label') ?? $log->section_key) : '',
                        $log->detail,
                        $log->ip,
                    ]));
                }
            });
            fclose($out);
        }, 'medixa-audit-log-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Stops spreadsheet formula injection from user-entered text. */
    public static function csvSafe(mixed $value): string
    {
        $value = (string) $value;

        return $value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true) ? "'".$value : $value;
    }

    /** @return list<int> */
    private function managedIds(User $user): array
    {
        return ParticipantAccess::query()
            ->where('user_id', $user->id)
            ->where('level', '>=', (int) config('medixa.manage_level', 4))
            ->pluck('participant_id')
            ->map(fn ($id): int => (int) $id)
            ->all();
    }

    /** @param list<int> $managedIds */
    private function filters(Request $request, array $managedIds): array
    {
        $participant = $request->integer('participant') ?: null;
        $date = function (string $key) use ($request): ?Carbon {
            $value = (string) $request->query($key, '');
            try {
                return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ? Carbon::createFromFormat('Y-m-d', $value) : null;
            } catch (\Throwable) {
                return null;
            }
        };

        return [
            'participant' => in_array($participant, $managedIds, true) ? $participant : null,
            'action' => ($action = trim((string) $request->query('action', ''))) !== '' ? $action : null,
            'from' => $date('from')?->startOfDay(),
            'to' => $date('to')?->endOfDay(),
        ];
    }

    /** @param list<int> $managedIds */
    private function query(array $managedIds, array $filters): Builder
    {
        return AccessLog::query()
            ->whereIn('participant_id', $managedIds)
            ->when($filters['participant'], fn (Builder $q, int $id) => $q->where('participant_id', $id))
            ->when($filters['action'], fn (Builder $q, string $a) => $q->where('action', $a))
            ->when($filters['from'], fn (Builder $q, Carbon $d) => $q->where('created_at', '>=', $d))
            ->when($filters['to'], fn (Builder $q, Carbon $d) => $q->where('created_at', '<=', $d))
            ->latest()
            ->latest('id');
    }
}
