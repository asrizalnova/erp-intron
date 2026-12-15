<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Resources\ActivityLogResource;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ActivityLogController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $filters = [
            'search' => $request->string('search')->trim()->value(),
            'event' => $request->string('event')->value(),
            'module' => $request->string('module')->value(),
            'from' => $request->date('from')?->format('Y-m-d'),
            'to' => $request->date('to')?->format('Y-m-d'),
        ];

        $logs = ActivityLog::query()
            ->search($filters['search'])
            ->when($filters['event'], fn ($query, $event) => $query->where('event', $event))
            ->when($filters['module'], fn ($query, $module) => $query->where('module', $module))
            ->when($filters['from'], fn ($query, $from) => $query->whereDate('created_at', '>=', $from))
            ->when($filters['to'], fn ($query, $to) => $query->whereDate('created_at', '<=', $to))
            ->latest()
            ->paginate(20)
            ->withQueryString()
            ->through(fn (ActivityLog $log): array => ActivityLogResource::make($log)->resolve());

        return Inertia::render('Master/ActivityLogs/Index', [
            'logs' => $logs,
            'filters' => $filters,
            'eventOptions' => ActivityLog::query()->distinct()->orderBy('event')->pluck('event'),
            'moduleOptions' => ActivityLog::query()->whereNotNull('module')->distinct()->orderBy('module')->pluck('module'),
        ]);
    }
}
