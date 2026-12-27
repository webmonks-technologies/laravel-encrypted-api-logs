<?php

declare(strict_types=1);

namespace Webmonks\ApiLogs\Http;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Webmonks\ApiLogs\ApiLog;

class ViewerController
{
    private const COLUMNS = ['id', 'direction', 'method', 'url', 'status', 'duration_ms', 'user_id', 'created_at'];

    public function index(Request $request)
    {
        $filters = array_map(static fn ($value) => is_string($value) ? trim($value) : '', $request->only(['q', 'direction', 'status', 'date']))
            + ['q' => '', 'direction' => '', 'status' => '', 'date' => ''];
        $query = ApiLog::query()->select(self::COLUMNS)->orderByDesc('id');

        if ($filters['q'] !== '') {
            $query->where('url', 'like', '%'.addcslashes($filters['q'], '%_\\').'%');
        }
        if (in_array($filters['direction'], ['incoming', 'outgoing'], true)) {
            $query->where('direction', $filters['direction']);
        }
        if (in_array($filters['status'], ['2', '3', '4', '5'], true)) {
            $query->whereBetween('status', [$filters['status'] * 100, $filters['status'] * 100 + 99]);
        } elseif ($filters['status'] === 'none') {
            $query->whereNull('status');
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/D', $filters['date'])) {
            $query->whereBetween('created_at', [$filters['date'].' 00:00:00', $filters['date'].' 23:59:59']);
        }

        return $this->page('index', ['logs' => $query->simplePaginate(50)->appends(array_filter($filters)), 'filters' => $filters]);
    }

    public function show($id)
    {
        $log = ApiLog::query()->findOrFail($id);
        try {
            $parts = ['Request' => $log->request, 'Response' => $log->response];
        } catch (DecryptException $e) {
            $parts = null;
        }

        return $this->page('show', ['log' => $log, 'parts' => $parts]);
    }

    private function page(string $view, array $data)
    {
        return response()->view("api-logs::{$view}", $data)->header('Cache-Control', 'no-store, private');
    }
}
