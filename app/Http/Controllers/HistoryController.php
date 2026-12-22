<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;

class HistoryController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $seesAll = $user->hasAnyRole([User::ROLE_ADMIN, User::ROLE_SECRETARY]);

        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'action' => (string) $request->query('action', ''),
            'role' => $seesAll ? (string) $request->query('role', '') : '',
        ];

        $query = ActivityLog::query()->orderByDesc('id');

        if (! $seesAll) {
            $query->where('user_id', $user->id);
        }

        if ($filters['q'] !== '') {
            $q = $filters['q'];
            $query->where(function ($sub) use ($q) {
                $sub->where('description', 'like', "%{$q}%")
                    ->orWhere('user_name', 'like', "%{$q}%");
            });
        }

        if ($filters['action'] !== '') {
            $query->where('action', $filters['action']);
        }

        if ($filters['role'] !== '') {
            $query->where('user_role', $filters['role']);
        }

        $logs = $query->paginate(20)
            ->withQueryString()
            ->through(fn (ActivityLog $log) => [
                'id' => $log->id,
                'user_name' => $log->user_name ?? 'Système',
                'user_role' => $log->user_role,
                'role_label' => User::ROLES[$log->user_role] ?? '—',
                'action' => $log->action,
                'action_label' => $this->actionLabel($log->action),
                'description' => $log->description,
                'created_at' => $log->created_at?->format('d/m/Y H:i'),
            ]);

        return Inertia::render('History/Index', [
            'logs' => $logs,
            'filters' => $filters,
            'actions' => [
                'created' => 'Création',
                'updated' => 'Modification',
                'deleted' => 'Suppression',
                'login' => 'Connexion',
                'logout' => 'Déconnexion',
            ],
            'roles' => User::ROLES,
            'scope' => $seesAll ? 'all' : 'own',
        ]);
    }

    private function actionLabel(string $action): string
    {
        return match ($action) {
            'created' => 'Création',
            'updated' => 'Modification',
            'deleted' => 'Suppression',
            'login' => 'Connexion',
            'logout' => 'Déconnexion',
            default => $action,
        };
    }
}
