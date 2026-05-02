<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Notifications\AdminPasswordOtpNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    public function list(Request $request): JsonResponse
    {
        $query = User::query()
            ->where('is_trashed', false)
            ->latest('id');

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($builder) use ($search): void {
                $builder->where('name', 'like', '%'.$search.'%')
                    ->orWhere('email', 'like', '%'.$search.'%');
            });
        }

        foreach (['is_active', 'is_admin'] as $filter) {
            if ($request->has($filter)) {
                $query->where($filter, $request->boolean($filter));
            }
        }

        $perPage = max(1, min((int) $request->integer('per_page', 15), 100));
        $users = $query->paginate($perPage)->withQueryString();

        return response()->json([
            'users' => UserResource::collection($users->items())->resolve(),
            'meta' => [
                'current_page' => $users->currentPage(),
                'last_page' => $users->lastPage(),
                'per_page' => $users->perPage(),
                'total' => $users->total(),
            ],
        ]);
    }

    public function deletedList(Request $request): JsonResponse
    {
        $query = User::query()
            ->where('is_trashed', true)
            ->latest('id');

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($builder) use ($search): void {
                $builder->where('name', 'like', '%'.$search.'%')
                    ->orWhere('email', 'like', '%'.$search.'%');
            });
        }

        foreach (['is_active', 'is_admin'] as $filter) {
            if ($request->has($filter)) {
                $query->where($filter, $request->boolean($filter));
            }
        }

        $perPage = max(1, min((int) $request->integer('per_page', 15), 100));
        $users = $query->paginate($perPage)->withQueryString();

        return response()->json([
            'users' => UserResource::collection($users->items())->resolve(),
            'meta' => [
                'current_page' => $users->currentPage(),
                'last_page' => $users->lastPage(),
                'per_page' => $users->perPage(),
                'total' => $users->total(),
            ],
        ]);
    }

    public function getById(int $id): JsonResponse
    {
        $user = User::where('is_trashed', false)->findOrFail($id);

        return response()->json([
            'user' => UserResource::make($user)->resolve(),
        ]);
    }

    public function create(StoreUserRequest $request): JsonResponse
    {
        $user = User::create($request->validated());

        return response()->json([
            'message' => 'User created successfully.',
            'user' => UserResource::make($user)->resolve(),
        ], 201);
    }

    public function update(UpdateUserRequest $request, int $id): JsonResponse
    {
        $user = User::where('is_trashed', false)->findOrFail($id);
        $user->fill($request->validated());
        $user->save();

        return response()->json([
            'message' => 'User updated successfully.',
            'user' => UserResource::make($user->fresh())->resolve(),
        ]);
    }

    public function delete(int $id): JsonResponse
    {
        $user = User::where('is_trashed', false)->findOrFail($id);
        $user->tokens()->delete();
        $user->forceFill([
            'is_trashed' => true,
        ])->save();

        return response()->json([
            'message' => 'User moved to trash successfully.',
        ]);
    }

    public function restore(int $id): JsonResponse
    {
        $user = User::where('is_trashed', true)->findOrFail($id);
        $user->forceFill([
            'is_trashed' => false,
        ])->save();

        return response()->json([
            'message' => 'User restored successfully.',
            'user' => UserResource::make($user->fresh())->resolve(),
        ]);
    }

    public function deletePermanently(int $id): JsonResponse
    {
        $user = User::where('is_trashed', true)->findOrFail($id);
        $user->tokens()->delete();
        $user->delete();

        return response()->json([
            'message' => 'User deleted permanently successfully.',
        ]);
    }

    public function sendOtp(Request $request, int $id): JsonResponse
    {
        $admin = $request->user();
        $user = User::where('is_trashed', false)->findOrFail($id);

        if (! $user->hasVerifiedEmail()) {
            $this->logOtpAttempt($request, $admin->id, $user, 'blocked_unverified');

            return response()->json([
                'message' => 'Cannot send a password reset OTP until the user verifies their email address.',
            ], 422);
        }

        $throttleSeconds = (int) Config::get('auth.passwords.users.throttle', 60);
        $table = Config::get('auth.passwords.users.table', 'password_reset_tokens');
        $existingToken = DB::table($table)
            ->where('email', $user->email)
            ->first();

        if ($existingToken) {
            $availableAt = Carbon::parse($existingToken->created_at)->addSeconds($throttleSeconds);
            $remainingSeconds = now()->diffInSeconds($availableAt, false);

            if ($remainingSeconds > 0) {
                $this->logOtpAttempt($request, $admin->id, $user, 'throttled', $remainingSeconds);

                return response()->json([
                    'message' => 'A password reset OTP was sent recently. Please wait '.$remainingSeconds.' seconds before requesting another one.',
                    'wait_seconds' => $remainingSeconds,
                ], 429);
            }
        }

        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        DB::table($table)->where('email', $user->email)->delete();
        DB::table($table)->insert([
            'email' => $user->email,
            'token' => Hash::make($otp),
            'created_at' => now(),
        ]);

        $user->notify(new AdminPasswordOtpNotification(
            otp: $otp,
            expiresInMinutes: (int) Config::get('auth.passwords.users.expire', 60),
        ));

        $this->logOtpAttempt($request, $admin->id, $user, 'sent');

        return response()->json([
            'message' => 'Password reset OTP sent successfully.',
        ]);
    }

    public function otpAuditList(Request $request): JsonResponse
    {
        $query = DB::table('user_otp_audit_logs as logs')
            ->join('users as admins', 'admins.id', '=', 'logs.admin_user_id')
            ->join('users as targets', 'targets.id', '=', 'logs.target_user_id')
            ->select([
                'logs.id',
                'logs.admin_user_id',
                'admins.name as admin_name',
                'admins.email as admin_email',
                'logs.target_user_id',
                'targets.name as target_name',
                'logs.target_email',
                'logs.status',
                'logs.wait_seconds',
                'logs.ip_address',
                'logs.user_agent',
                'logs.meta',
                'logs.created_at',
            ])
            ->orderByDesc('logs.id');

        if ($request->filled('user_id')) {
            $query->where('logs.target_user_id', (int) $request->integer('user_id'));
        }

        if ($request->filled('admin_user_id')) {
            $query->where('logs.admin_user_id', (int) $request->integer('admin_user_id'));
        }

        if ($request->filled('status')) {
            $query->where('logs.status', (string) $request->query('status'));
        }

        if ($request->filled('date_from')) {
            $query->where('logs.created_at', '>=', Carbon::parse((string) $request->query('date_from'))->startOfDay());
        }

        if ($request->filled('date_to')) {
            $query->where('logs.created_at', '<=', Carbon::parse((string) $request->query('date_to'))->endOfDay());
        }

        $perPage = max(1, min((int) $request->integer('per_page', 15), 100));
        $logs = $query->paginate($perPage)->withQueryString();

        return response()->json([
            'logs' => collect($logs->items())->map(function (object $log): array {
                return [
                    'id' => $log->id,
                    'admin' => [
                        'id' => $log->admin_user_id,
                        'name' => $log->admin_name,
                        'email' => $log->admin_email,
                    ],
                    'target_user' => [
                        'id' => $log->target_user_id,
                        'name' => $log->target_name,
                        'email' => $log->target_email,
                    ],
                    'status' => $log->status,
                    'wait_seconds' => $log->wait_seconds,
                    'ip_address' => $log->ip_address,
                    'user_agent' => $log->user_agent,
                    'meta' => $log->meta ? json_decode($log->meta, true, 512, JSON_THROW_ON_ERROR) : null,
                    'created_at' => $log->created_at,
                ];
            })->values()->all(),
            'meta' => [
                'current_page' => $logs->currentPage(),
                'last_page' => $logs->lastPage(),
                'per_page' => $logs->perPage(),
                'total' => $logs->total(),
            ],
        ]);
    }

    private function logOtpAttempt(Request $request, int $adminUserId, User $user, string $status, ?int $waitSeconds = null): void
    {
        DB::table('user_otp_audit_logs')->insert([
            'admin_user_id' => $adminUserId,
            'target_user_id' => $user->id,
            'target_email' => $user->email,
            'status' => $status,
            'wait_seconds' => $waitSeconds,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'meta' => json_encode([
                'verified' => $user->hasVerifiedEmail(),
                'is_active' => (bool) $user->is_active,
                'is_trashed' => (bool) $user->is_trashed,
            ], JSON_THROW_ON_ERROR),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}