<?php

declare(strict_types=1);

namespace Vts\Controllers;

use Vts\Core\Auth;
use Vts\Core\Controller;
use Vts\Core\Database;
use Vts\Core\Request;
use Vts\Core\Validator;

class UserController extends Controller
{
    public function __construct()
    {
        Auth::requireRole('super_admin', 'campaign_director');
    }

    public function index(): void
    {
        $q = trim((string) Request::input('q'));
        $roleFilter = (string) Request::input('role');
        $statusFilter = (string) Request::input('status');

        $where = ['u.deleted_at IS NULL'];
        $params = [];
        if ($q !== '') {
            $where[] = '(u.first_name LIKE :q OR u.last_name LIKE :q OR u.email LIKE :q OR u.phone LIKE :q)';
            $params['q'] = '%' . $q . '%';
        }
        if ($roleFilter !== '') {
            $where[] = 'EXISTS (SELECT 1 FROM user_roles ur2 JOIN roles r2 ON r2.id=ur2.role_id WHERE ur2.user_id=u.id AND r2.`key`=:roleFilter)';
            $params['roleFilter'] = $roleFilter;
        }
        if ($statusFilter !== '') {
            $where[] = 'u.status = :statusFilter';
            $params['statusFilter'] = (int)$statusFilter;
        }

        $sql = 'SELECT u.*, GROUP_CONCAT(r.name ORDER BY r.name SEPARATOR ", ") AS role_names
                  FROM users u
                  LEFT JOIN user_roles ur ON ur.user_id = u.id
                  LEFT JOIN roles r ON r.id = ur.role_id
                 WHERE ' . implode(' AND ', $where) . '
                 GROUP BY u.id ORDER BY u.created_at DESC';

        $count = 'SELECT COUNT(DISTINCT u.id) FROM users u WHERE ' . implode(' AND ', $where);
        $pagination = $this->paginate($sql, $params, $count, $params, 25);

        $roles = Database::fetchAll('SELECT * FROM roles ORDER BY name');

        $this->render('users/index', [
            'pageTitle' => 'Users &amp; Roles',
            'pageSubtitle' => 'Personnel administration',
            'pagination' => $pagination,
            'roles' => $roles,
            'q' => $q,
            'roleFilter' => $roleFilter,
            'statusFilter' => $statusFilter,
        ]);
    }

    public function create(): void
    {
        $roles = Database::fetchAll('SELECT * FROM roles ORDER BY name');
        $states = Database::fetchAll('SELECT * FROM states ORDER BY name');
        $this->render('users/form', [
            'pageTitle' => 'Create User',
            'user' => null,
            'roles' => $roles,
            'states' => $states,
        ]);
    }

    public function store(): void
    {
        $data = Request::all();
        $errors = Validator::validate($data, [
            'first_name' => 'required|max:100',
            'last_name' => 'required|max:100',
            'email' => 'required|email|max:190',
            'role_id' => 'required|numeric',
            'password' => 'required|min:8',
        ]);

        if ($data['password'] !== ($data['password_confirmation'] ?? '')) {
            $errors['password_confirmation'] = 'Passwords do not match.';
        }
        if ($errors) {
            $this->errorJson('Please fix the highlighted fields.', 422, $errors);
        }

        $email = strtolower(trim($data['email']));
        if (Database::fetch('SELECT id FROM users WHERE email = :e', ['e' => $email])) {
            $this->errorJson('A user with that email already exists.', 422, ['email' => 'Email already in use.']);
        }

        // Multi-table write (users + user_roles + user_geographies) — single unit.
        $userId = Database::transaction(function () use ($data, $email) {
            $uid = Database::insert('users', [
                'first_name' => trim($data['first_name']),
                'last_name' => trim($data['last_name']),
                'email' => $email,
                'phone' => normalize_phone($data['phone'] ?? null),
                'password_hash' => Auth::hashPassword($data['password']),
                'status' => 1,
                'must_change_password' => 1,
                'created_by' => Auth::id(),
            ]);

            Database::insert('user_roles', ['user_id' => $uid, 'role_id' => (int)$data['role_id']]);

            // Optional geographic responsibility
            if (!empty($data['state_id'])) {
                Database::insert('user_geographies', [
                    'user_id' => $uid,
                    'state_id' => (int)$data['state_id'] ?: null,
                    'lga_id' => (int)($data['lga_id'] ?? 0) ?: null,
                    'ward_id' => (int)($data['ward_id'] ?? 0) ?: null,
                ]);
            }
            return $uid;
        });

        $this->audit('user_create', 'user', 'user', $userId, "Created {$data['first_name']} {$data['last_name']}");
        $this->successJson(['id' => $userId], 'User created successfully.');
    }

    public function show(string $id): void
    {
        $user = $this->findUser((int)$id);
        $activity = Database::fetchAll(
            'SELECT * FROM audit_logs WHERE user_id = :id ORDER BY created_at DESC LIMIT 50',
            ['id' => (int)$id]);
        $geo = Database::fetch(
            'SELECT ug.*, s.name AS state_name, l.name AS lga_name, w.name AS ward_name
               FROM user_geographies ug
               LEFT JOIN states s ON s.id = ug.state_id
               LEFT JOIN lgas l ON l.id = ug.lga_id
               LEFT JOIN wards w ON w.id = ug.ward_id
              WHERE ug.user_id = :id LIMIT 1',
            ['id' => (int)$id]);
        $this->render('users/show', [
            'pageTitle' => 'User Profile',
            'user' => $user,
            'activity' => $activity,
            'geo' => $geo,
        ]);
    }

    public function edit(string $id): void
    {
        $user = $this->findUser((int)$id);
        $roles = Database::fetchAll('SELECT * FROM roles ORDER BY name');
        $userRole = Database::fetch(
            'SELECT role_id FROM user_roles WHERE user_id = :id LIMIT 1', ['id' => (int)$id]);
        $geo = Database::fetch('SELECT * FROM user_geographies WHERE user_id = :id LIMIT 1', ['id' => (int)$id]);
        $states = Database::fetchAll('SELECT * FROM states ORDER BY name');
        $this->render('users/form', [
            'pageTitle' => 'Edit User',
            'user' => $user,
            'userRoleId' => $userRole['role_id'] ?? null,
            'geo' => $geo,
            'roles' => $roles,
            'states' => $states,
        ]);
    }

    public function update(string $id): void
    {
        $user = $this->findUser((int)$id);
        $data = Request::all();
        $errors = Validator::validate($data, [
            'first_name' => 'required|max:100',
            'last_name' => 'required|max:100',
            'email' => 'required|email|max:190',
            'role_id' => 'required|numeric',
        ]);
        if ($errors) {
            $this->errorJson('Please fix the highlighted fields.', 422, $errors);
        }

        $email = strtolower(trim($data['email']));
        $dup = Database::fetch('SELECT id FROM users WHERE email = :e AND id <> :id', ['e' => $email, 'id' => (int)$id]);
        if ($dup) {
            $this->errorJson('A user with that email already exists.', 422, ['email' => 'Email already in use.']);
        }

        // Multi-table write (users, roles, geographies) must not be partially applied.
        Database::transaction(function () use ($data, $id) {
            Database::update('users', [
                'first_name' => trim($data['first_name']),
                'last_name' => trim($data['last_name']),
                'email' => strtolower(trim($data['email'])),
                'phone' => normalize_phone($data['phone'] ?? null),
            ], 'id = :id', ['id' => (int)$id]);

            Database::delete('user_roles', 'user_id = :id', ['id' => (int)$id]);
            Database::insert('user_roles', ['user_id' => (int)$id, 'role_id' => (int)$data['role_id']]);

            Database::delete('user_geographies', 'user_id = :id', ['id' => (int)$id]);
            if (!empty($data['state_id'])) {
                Database::insert('user_geographies', [
                    'user_id' => (int)$id,
                    'state_id' => (int)$data['state_id'] ?: null,
                    'lga_id' => (int)($data['lga_id'] ?? 0) ?: null,
                    'ward_id' => (int)($data['ward_id'] ?? 0) ?: null,
                ]);
            }
        });

        $this->audit('user_update', 'user', 'user', (int)$id, 'Updated user profile');
        $this->successJson(['id' => (int)$id], 'User updated successfully.');
    }

    public function toggleStatus(string $id): void
    {
        $user = $this->findUser((int)$id);
        if ((int)$user['id'] === Auth::id()) {
            $this->errorJson('You cannot deactivate your own account.', 422);
        }
        $newStatus = (int)$user['status'] === 1 ? 0 : 1;
        Database::update('users', ['status' => $newStatus], 'id = :id', ['id' => (int)$id]);
        $this->audit('user_status_change', 'user', 'user', (int)$id,
            $newStatus ? 'Activated account' : 'Deactivated account');
        $this->successJson(['status' => $newStatus], 'User status updated.');
    }

    public function resetPassword(string $id): void
    {
        $user = $this->findUser((int)$id);
        $password = (string) Request::input('password');
        if (mb_strlen($password) < 8) {
            $this->errorJson('Password must be at least 8 characters.');
        }
        Database::update('users', [
            'password_hash' => Auth::hashPassword($password),
            'must_change_password' => 1,
            'two_factor_secret' => null,
        ], 'id = :id', ['id' => (int)$id]);
        $this->audit('user_password_reset', 'user', 'user', (int)$id, 'Administrator reset password');
        $this->successJson([], 'Password reset successfully.');
    }

    public function roles(): void
    {
        $roles = Database::fetchAll(
            'SELECT r.*, (SELECT COUNT(*) FROM user_roles ur WHERE ur.role_id = r.id) AS user_count
               FROM roles r ORDER BY r.name');
        $this->render('users/roles', [
            'pageTitle' => 'Roles &amp; Permissions',
            'roles' => $roles,
        ]);
    }

    private function findUser(int $id): array
    {
        $user = Database::fetch(
            'SELECT u.*, GROUP_CONCAT(r.name ORDER BY r.name SEPARATOR ", ") AS role_names
               FROM users u
               LEFT JOIN user_roles ur ON ur.user_id = u.id
               LEFT JOIN roles r ON r.id = ur.role_id
              WHERE u.id = :id AND u.deleted_at IS NULL GROUP BY u.id LIMIT 1',
            ['id' => $id]);
        if (!$user) {
            $this->errorJson('User not found.', 404);
        }
        return $user;
    }
}
