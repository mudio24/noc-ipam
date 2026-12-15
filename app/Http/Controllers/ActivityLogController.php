<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Support\ActivityLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ActivityLogController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->requireLogsPermission($request);

        $perPage = min(100, max(10, (int) $request->integer('per_page', 25)));
        $query = $this->filteredQuery($request)->orderByDesc('id');
        $paginator = $query->paginate($perPage);

        $tz = config('app.timezone', 'Asia/Jakarta');

        $logs = collect($paginator->items())->map(fn (ActivityLog $log): array => [
            'id' => $log->id,
            'user_id' => $log->user_id,
            'actor_name' => $log->actor_name ?? 'System',
            'actor_username' => $log->actor_username,
            'actor_role' => $log->actor_role,
            'module' => $log->module,
            'action' => $log->action,
            'severity' => $log->severity,
            'subject_type' => $log->subject_type,
            'subject_id' => $log->subject_id,
            'subject_label' => $log->subject_label,
            'description' => $log->description,
            'properties' => $log->properties,
            'ip_address' => $log->ip_address,
            'user_agent' => $log->user_agent,
            'created_at' => $log->created_at?->timezone($tz)->format('d M Y H:i:s'),
            'created_at_human' => $log->created_at?->diffForHumans(),
        ])->all();

        $todayStart = now($tz)->startOfDay()->utc();

        $stats = [
            'total' => ActivityLog::query()->count(),
            'today' => ActivityLog::query()->where('created_at', '>=', $todayStart)->count(),
            'warnings' => ActivityLog::query()->whereIn('severity', ['warning', 'danger'])->count(),
            'auth_events' => ActivityLog::query()->where('module', 'auth')->count(),
        ];

        return response()->json([
            'logs' => $logs,
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
            ],
            'stats' => $stats,
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $this->requireLogsPermission($request);

        $rows = $this->filteredQuery($request)
            ->orderByDesc('id')
            ->limit(2000)
            ->get();

        $tz = config('app.timezone', 'Asia/Jakarta');
        $filename = 'noc-ipam-activity-logs-'.now($tz)->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($rows, $tz): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }

            fputcsv($out, [
                'ID',
                'Waktu',
                'Pelaku',
                'Username',
                'Role',
                'Modul',
                'Aksi',
                'Severity',
                'Objek',
                'Keterangan',
                'IP_Address',
            ]);

            foreach ($rows as $log) {
                fputcsv($out, [
                    $log->id,
                    $log->created_at?->timezone($tz)->format('Y-m-d H:i:s'),
                    $log->actor_name,
                    $log->actor_username,
                    $log->actor_role,
                    $log->module,
                    $log->action,
                    $log->severity,
                    $log->subject_label,
                    $log->description,
                    $log->ip_address,
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function purge(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'days' => ['required', 'integer', 'in:0,7,30,90'],
        ]);

        $days = (int) $validated['days'];

        if ($days === 0) {
            $deleted = ActivityLog::query()->delete();
            $scopeText = 'seluruh log aktivitas';
        } else {
            $cutoff = now()->subDays($days);
            $deleted = ActivityLog::query()->where('created_at', '<', $cutoff)->delete();
            $scopeText = "log aktivitas lebih lama dari {$days} hari";
        }

        ActivityLogger::record(
            module: 'data',
            action: 'logs_purged',
            description: "Membersihkan {$scopeText} ({$deleted} entri dihapus).",
            subjectType: 'ActivityLog',
            subjectLabel: $days === 0 ? 'Semua Log' : "> {$days} Hari",
            severity: 'warning',
            properties: ['days' => $days, 'deleted_count' => $deleted],
            request: $request,
        );

        return response()->json([
            'message' => "Berhasil menghapus {$deleted} entri log aktivitas.",
            'deleted_count' => $deleted,
        ]);
    }

    /**
     * @return Builder<ActivityLog>
     */
    private function filteredQuery(Request $request): Builder
    {
        $query = ActivityLog::query();

        $search = trim((string) $request->query('search', ''));
        if ($search !== '') {
            $query->where(function (Builder $q) use ($search): void {
                $like = "%{$search}%";
                $q->where('description', 'like', $like)
                    ->orWhere('subject_label', 'like', $like)
                    ->orWhere('actor_name', 'like', $like)
                    ->orWhere('actor_username', 'like', $like)
                    ->orWhere('action', 'like', $like)
                    ->orWhere('ip_address', 'like', $like);
            });
        }

        $module = (string) $request->query('module', 'ALL');
        if ($module !== '' && $module !== 'ALL') {
            $query->where('module', $module);
        }

        $severity = (string) $request->query('severity', 'ALL');
        if ($severity !== '' && $severity !== 'ALL') {
            $query->where('severity', $severity);
        }

        $tz = config('app.timezone', 'Asia/Jakarta');
        $dateFrom = trim((string) $request->query('date_from', ''));
        if ($dateFrom !== '') {
            try {
                $start = Carbon::parse($dateFrom, $tz)->startOfDay()->utc();
                $query->where('created_at', '>=', $start);
            } catch (\Throwable) {
                // Ignore malformed date filter
            }
        }

        $dateTo = trim((string) $request->query('date_to', ''));
        if ($dateTo !== '') {
            try {
                $end = Carbon::parse($dateTo, $tz)->endOfDay()->utc();
                $query->where('created_at', '<=', $end);
            } catch (\Throwable) {
                // Ignore malformed date filter
            }
        }

        return $query;
    }

    private function requireLogsPermission(Request $request): void
    {
        if (! $request->user() || ! $request->user()->hasPermission('logs.view')) {
            abort(403, 'Anda tidak memiliki izin melihat Log Aktivitas.');
        }
    }
}
