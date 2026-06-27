<?php

declare(strict_types=1);

require_once __DIR__ . '/../../bootstrap/autoload.php';
require_once __DIR__ . '/../../config/database.php';

use App\Auth\AuthenticatedUser;
use App\Authorization\AuthorizationService;
use App\Http\ErrorRenderer;
use App\Security\CsrfTokenManager;
use App\Security\RateLimiter;
use App\Security\SecurityEventLogger;
use App\Session\SessionManager;
use App\Session\SessionValidator;

class Auth {
    private $db;

    public function __construct() {
        SessionManager::start();
        $this->db = Database::connect();
    }

    /**
     * Register a new user
     */
    public function register($firstName, $lastName, $email, $password, $roleName = 'client') {
        $stmt = $this->db->prepare("SELECT id FROM roles WHERE name = :name");
        $stmt->execute(['name' => $roleName]);
        $role = $stmt->fetch();
        
        if (!$role) {
            return ['success' => false, 'message' => 'Invalid role specified.'];
        }
        
        $stmt = $this->db->prepare("SELECT id FROM users WHERE email = :email");
        $stmt->execute(['email' => $email]);
        if ($stmt->fetch()) {
            return ['success' => false, 'message' => 'Email already registered.'];
        }

        $passwordHash = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $this->db->prepare("
            INSERT INTO users (role_id, first_name, last_name, email, password_hash) 
            VALUES (:role_id, :first_name, :last_name, :email, :password_hash)
        ");
        
        $success = $stmt->execute([
            'role_id'       => $role['id'],
            'first_name'    => $firstName,
            'last_name'     => $lastName,
            'email'         => $email,
            'password_hash' => $passwordHash
        ]);

        return ['success' => $success, 'message' => $success ? 'Registration successful.' : 'Registration failed.'];
    }

    /**
     * Authenticate a user
     */
    public function login($email, $password) {
        if ($this->isLoginRateLimited()) {
            return [
                'success' => false,
                'message' => 'Too many attempts. Please try again in 15 minutes.',
                'message_key' => 'rate_limited',
            ];
        }

        $email = trim($email);

        $stmt = $this->db->prepare("
            SELECT u.*, r.name AS role_name
            FROM users u
            JOIN roles r ON u.role_id = r.id
            WHERE u.email = :email AND u.status = 'active'
        ");
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            $this->resetLoginAttempts($email);

            SessionManager::regenerate(true);

            $authenticated = AuthenticatedUser::fromDatabaseRow($user);
            foreach ($authenticated->toSessionPayload() as $key => $value) {
                $_SESSION[$key] = $value;
            }

            SessionManager::initSecurityMeta();

            $updateStmt = $this->db->prepare("UPDATE users SET last_login_at = NOW() WHERE id = :id");
            $updateStmt->execute(['id' => $user['id']]);

            SecurityEventLogger::log($this->db, 'auth.login.success', (int) $user['id'], [
                'ip' => $_SERVER['REMOTE_ADDR'] ?? null,
            ]);

            return ['success' => true, 'role' => $user['role_name']];
        }

        $this->recordFailedLoginAttempt();

        SecurityEventLogger::log($this->db, 'auth.login.failed', null, [
            'ip' => $_SERVER['REMOTE_ADDR'] ?? null,
        ], $email);

        return [
            'success' => false,
            'message' => 'Invalid email or password.',
            'message_key' => 'invalid_credentials',
        ];
    }

    public static function csrfToken(): string
    {
        return CsrfTokenManager::token();
    }

    public static function validateCsrf(?string $token): bool
    {
        return CsrfTokenManager::validate($token);
    }

    private function isLoginRateLimited(): bool
    {
        $ip = RateLimiter::clientIp();
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $emailKey = $email !== '' ? hash('sha256', $email) : 'unknown';

        return RateLimiter::tooManyAttempts("login:ip:{$ip}", 20, 900)
            || RateLimiter::tooManyAttempts("login:email:{$emailKey}", 5, 900);
    }

    private function recordFailedLoginAttempt(): void
    {
        $ip = RateLimiter::clientIp();
        RateLimiter::increment("login:ip:{$ip}", 900);

        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        if ($email !== '') {
            RateLimiter::increment('login:email:' . hash('sha256', $email), 900);
        }
    }

    private function resetLoginAttempts(?string $email = null): void
    {
        RateLimiter::clear('login:ip:' . RateLimiter::clientIp());
        if ($email !== null && $email !== '') {
            RateLimiter::clear('login:email:' . hash('sha256', strtolower(trim($email))));
        }
    }

    public static function baseUrl(): string
    {
        static $base = null;
        if ($base !== null) {
            return $base;
        }

        if (!empty($_ENV['APP_URL'])) {
            $base = rtrim($_ENV['APP_URL'], '/');
            return $base;
        }

        $envFile = __DIR__ . '/../../.env';
        if (is_readable($envFile)) {
            $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            foreach ($lines as $line) {
                if (strpos(trim($line), '#') === 0 || strpos($line, '=') === false) {
                    continue;
                }
                [$key, $value] = explode('=', $line, 2);
                if (trim($key) === 'APP_URL') {
                    $base = rtrim(trim($value, " \t\"'"), '/');
                    return $base;
                }
            }
        }

        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/');
        $publicPath = preg_replace('#/(admin|driver|api|client)(/.*)?$#', '', dirname($script));
        if ($publicPath === '.' || $publicPath === '') {
            $publicPath = dirname($script);
        }

        $base = $scheme . '://' . $host . rtrim($publicPath, '/');
        return $base;
    }

    public static function url(string $path = ''): string
    {
        return self::baseUrl() . '/' . ltrim($path, '/');
    }

    public function logout() {
        SessionManager::start();

        $userId = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;

        if ($userId) {
            SecurityEventLogger::log($this->db, 'auth.logout', $userId, [
                'ip' => $_SERVER['REMOTE_ADDR'] ?? null,
            ]);
        }

        SessionManager::destroy();
        SessionManager::sendNoCacheHeaders();
    }

    public static function requireLogin() {
        SessionManager::start();

        $expiredReason = SessionValidator::validate();
        if ($expiredReason !== null && isset($_SESSION['user_id'])) {
            $userId = (int) $_SESSION['user_id'];
            try {
                $db = Database::connect();
                SecurityEventLogger::log($db, 'auth.session.expired', $userId, [
                    'reason' => $expiredReason,
                ]);
            } catch (\Throwable) {
            }

            SessionManager::destroy();

            if (self::wantsJsonResponse()) {
                ErrorRenderer::render(419, 'Session expired.');
            }

            ErrorRenderer::render(419, 'Your session has expired. Please sign in again.', self::url('login.php?reason=session_expired'));
        }

        if (!isset($_SESSION['user_id'])) {
            if (self::wantsJsonResponse()) {
                ErrorRenderer::render(401, 'Authentication required.');
            }
            header('Location: ' . self::url('login.php'));
            exit;
        }

        SessionManager::touch();
    }

    private static function wantsJsonResponse(): bool
    {
        return \App\Security\SecurityGate::wantsJsonResponse();
    }

    public static function redirectByRole() {
        $role = $_SESSION['role_slug'] ?? $_SESSION['role'] ?? null;
        if (!$role) {
            header('Location: ' . self::url('login.php'));
            exit;
        }

        $driverRoles = ['chauffeur', 'driver'];
        $branchRoles = ['branch_manager', 'chef_agence'];
        $staffRoles = [
            'super_admin', 'admin', 'manager', 'mini_admin',
        ];
        $warehouseRoles = ['magasinier'];

        if (in_array($role, $driverRoles, true)) {
            header('Location: ' . self::url('driver/dashboard.php'));
            exit;
        }

        $cashierRoles = ['cashier', 'caissier'];
        if (in_array($role, $cashierRoles, true)) {
            $agencyId = isset($_SESSION['agency_id']) ? (int) $_SESSION['agency_id'] : 0;
            if ($agencyId > 0) {
                header('Location: ' . self::url('cashier/dashboard.php'));
                exit;
            }
        }

        $agentRoles = ['agent', 'receptionist'];
        if (in_array($role, $agentRoles, true)) {
            $agencyId = isset($_SESSION['agency_id']) ? (int) $_SESSION['agency_id'] : 0;
            if ($agencyId > 0) {
                header('Location: ' . self::url('agent/dashboard.php'));
                exit;
            }
        }

        if (in_array($role, $branchRoles, true)) {
            $agencyId = isset($_SESSION['agency_id']) ? (int) $_SESSION['agency_id'] : 0;
            if ($agencyId > 0) {
                try {
                    $db = Database::connect();
                    $stmt = $db->prepare("SELECT type FROM agencies WHERE id = ? AND is_active = 1 LIMIT 1");
                    $stmt->execute([$agencyId]);
                    $type = $stmt->fetchColumn();
                    if ($type === 'branch') {
                        header('Location: ' . self::url('branch/dashboard.php'));
                        exit;
                    }
                } catch (Throwable) {
                }
            }
        }

        if (in_array($role, $warehouseRoles, true)) {
            $agencyId = isset($_SESSION['agency_id']) ? (int) $_SESSION['agency_id'] : 0;
            if ($agencyId > 0) {
                header('Location: ' . self::url('warehouse/dashboard.php'));
                exit;
            }
        }

        if (in_array($role, array_merge($staffRoles, $branchRoles, $agentRoles, $cashierRoles, $warehouseRoles), true) || $role === 'client') {
            header('Location: ' . self::url('admin/dashboard.php'));
            exit;
        }

        header('Location: ' . self::url('admin/dashboard.php'));
        exit;
    }

    public function hasPermission($permissionName) {
        if (!isset($_SESSION['user_id'])) {
            return false;
        }

        $user = AuthenticatedUser::fromSession($_SESSION);
        if ($user === null) {
            return false;
        }

        return (new AuthorizationService($this->db))->hasPermission($user, $permissionName);
    }

    public function requirePermission($permissionName) {
        self::requireLogin();

        try {
            $user = AuthenticatedUser::fromSession($_SESSION);
            if ($user === null) {
                throw new \App\Authorization\Exceptions\UnauthorizedException();
            }

            $authz = new AuthorizationService($this->db);
            if (!$authz->hasPermission($user, $permissionName)) {
                throw new \App\Authorization\Exceptions\ForbiddenException(
                    "Missing permission: {$permissionName}",
                    $permissionName
                );
            }
        } catch (\App\Authorization\Exceptions\UnauthorizedException) {
            if (self::wantsJsonResponse()) {
                ErrorRenderer::render(401, 'Authentication required.');
            }
            header('Location: ' . self::url('login.php'));
            exit;
        } catch (\App\Authorization\Exceptions\ForbiddenException $e) {
            try {
                SecurityEventLogger::log($this->db, 'auth.permission.denied', (int) $_SESSION['user_id'], [
                    'permission' => $permissionName,
                ]);
            } catch (\Throwable) {
            }

            ErrorRenderer::render(403, $e->getMessage());
        }
    }
}
