<?php
// C:\xampp\htdocs\dashboard\workstation\ColisTrak\app\Core\Auth.php

require_once __DIR__ . '/../../config/database.php';

class Auth {
    private $db;

    public function __construct() {
        // Start secure session if not already started
        if (session_status() === PHP_SESSION_NONE) {
            ini_set('session.cookie_httponly', 1);
            ini_set('session.use_only_cookies', 1);
            // In production, ensure this is uncommented if using HTTPS
            // ini_set('session.cookie_secure', 1); 
            session_start();
        }
        $this->db = Database::connect();
    }

    /**
     * Register a new user
     */
    public function register($firstName, $lastName, $email, $password, $roleName = 'client') {
        // Fetch role ID to prevent SQL injection and ensure role exists
        $stmt = $this->db->prepare("SELECT id FROM roles WHERE name = :name");
        $stmt->execute(['name' => $roleName]);
        $role = $stmt->fetch();
        
        if (!$role) {
            return ['success' => false, 'message' => 'Invalid role specified.'];
        }
        
        // Check if email already exists
        $stmt = $this->db->prepare("SELECT id FROM users WHERE email = :email");
        $stmt->execute(['email' => $email]);
        if ($stmt->fetch()) {
            return ['success' => false, 'message' => 'Email already registered.'];
        }

        // Secure Password Hashing using Argon2 (or default to bcrypt)
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);

        // Insert new user using prepared statements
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

        // Verify password against stored hash
        if ($user && password_verify($password, $user['password_hash'])) {
            $this->resetLoginAttempts();
            
            // Critical Security: Prevent Session Hijacking Fixation
            session_regenerate_id(true);

            // Store minimal needed data in session
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['role_id'] = $user['role_id'];
            $_SESSION['role'] = $user['role_name'];
            $_SESSION['role_slug'] = $user['role_name'];
            $_SESSION['name'] = $user['first_name'] . ' ' . $user['last_name'];
            $_SESSION['agency_id'] = $user['agency_id'];
            $_SESSION['locale'] = $user['locale'] ?? 'fr';
            
            // Update last login timestamp
            $updateStmt = $this->db->prepare("UPDATE users SET last_login_at = NOW() WHERE id = :id");
            $updateStmt->execute(['id' => $user['id']]);

            return ['success' => true, 'role' => $user['role_name']];
        }

        $this->recordFailedLoginAttempt();

        return [
            'success' => false,
            'message' => 'Invalid email or password.',
            'message_key' => 'invalid_credentials',
        ];
    }

    public static function csrfToken(): string
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    public static function validateCsrf(?string $token): bool
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        return isset($_SESSION['csrf_token'])
            && is_string($token)
            && hash_equals($_SESSION['csrf_token'], $token);
    }

    private function isLoginRateLimited(): bool
    {
        $attempts = $_SESSION['login_attempts'] ?? ['count' => 0, 'first_at' => time()];
        if (time() - (int) $attempts['first_at'] > 900) {
            $this->resetLoginAttempts();
            return false;
        }
        return (int) $attempts['count'] >= 5;
    }

    private function recordFailedLoginAttempt(): void
    {
        $attempts = $_SESSION['login_attempts'] ?? ['count' => 0, 'first_at' => time()];
        if (time() - (int) $attempts['first_at'] > 900) {
            $attempts = ['count' => 0, 'first_at' => time()];
        }
        $attempts['count'] = (int) $attempts['count'] + 1;
        $_SESSION['login_attempts'] = $attempts;
    }

    private function resetLoginAttempts(): void
    {
        $_SESSION['login_attempts'] = ['count' => 0, 'first_at' => time()];
    }

    /**
     * Public web root URL (respects APP_URL or auto-detects from request).
     */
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

    /**
     * Terminate the session
     */
    public function logout() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        // Unset all session variables
        $_SESSION = [];
        
        // Destroy the session
        session_destroy();
        
        // Destroy the session cookie
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
    }

    /**
     * Middleware check: Require user to be logged in
     */
    public static function requireLogin() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (!isset($_SESSION['user_id'])) {
            header('Location: ' . self::url('login.php'));
            exit;
        }
    }

    /**
     * Role-based Redirection
     */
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

    /**
     * RBAC: Check if the logged-in user has a specific permission
     */
    public function hasPermission($permissionName) {
        if (!isset($_SESSION['role_id'])) return false;
        
        // Super admin override
        if (isset($_SESSION['role']) && $_SESSION['role'] === 'super_admin') return true;

        $stmt = $this->db->prepare("
            SELECT 1 FROM role_permissions rp
            JOIN permissions p ON rp.permission_id = p.id
            WHERE rp.role_id = :role_id AND p.name = :perm_name
        ");
        $stmt->execute(['role_id' => $_SESSION['role_id'], 'perm_name' => $permissionName]);
        
        return (bool) $stmt->fetch();
    }

    /**
     * Middleware: Require specific permission to access route
     */
    public function requirePermission($permissionName) {
        self::requireLogin();
        if (!$this->hasPermission($permissionName)) {
            http_response_code(403);
            die("403 Forbidden: You do not have the required permission ({$permissionName}) to access this resource.");
        }
    }
}
