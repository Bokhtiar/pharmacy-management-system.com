<?php

namespace App\Http\Controllers\Admin;

use App\Enums\LoginEventType;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Models\UserLoginLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    private const DATE_RULES = [
        'user_id' => ['nullable', 'integer'],
        'from' => ['nullable', 'date_format:Y-m-d'],
        'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
    ];

    public function index(Request $request): View
    {
        $filters = $request->validate([...self::DATE_RULES, 'action' => ['nullable', 'string', 'max:80'], 'entity_type' => ['nullable', 'string', 'max:60']]);

        return view('admin.audit-logs', [
            'logs' => $this->filter(AuditLog::with('user'), $filters)
                ->when($filters['action'] ?? null, fn ($query, $action) => $query->where('action', $action))
                ->when($filters['entity_type'] ?? null, fn ($query, $type) => $query->where('entity_type', $type))
                ->latest('id')->paginate(50)->withQueryString(),
            'users' => $this->users(),
            'actions' => AuditLog::distinct()->orderBy('action')->pluck('action', 'action'),
            'entityTypes' => AuditLog::distinct()->orderBy('entity_type')->pluck('entity_type', 'entity_type'),
        ]);
    }

    public function logins(Request $request): View
    {
        $filters = $request->validate([...self::DATE_RULES, 'event_type' => ['nullable', Rule::enum(LoginEventType::class)]]);

        return view('admin.login-history', [
            'logs' => $this->filter(UserLoginLog::with('user'), $filters)
                ->when($filters['event_type'] ?? null, fn ($query, $type) => $query->where('event_type', $type))
                ->latest('id')->paginate(50)->withQueryString(),
            'users' => $this->users(),
        ]);
    }

    /**
     * @template T of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<T>  $query
     * @param  array<string, mixed>  $filters
     * @return Builder<T>
     */
    private function filter(Builder $query, array $filters): Builder
    {
        return $query->when($filters['user_id'] ?? null, fn ($query, $id) => $query->where('user_id', $id))
            ->when($filters['from'] ?? null, fn ($query, $date) => $query->whereDate('created_at', '>=', $date))
            ->when($filters['to'] ?? null, fn ($query, $date) => $query->whereDate('created_at', '<=', $date));
    }

    /**
     * @return Collection<int, string>
     */
    private function users(): Collection
    {
        return User::withTrashed()->orderBy('full_name')->pluck('full_name', 'id');
    }
}
