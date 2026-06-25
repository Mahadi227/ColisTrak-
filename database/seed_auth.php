<?php
// C:\xampp\htdocs\dashboard\workstation\ColisTrak\database\seed_auth.php
require_once __DIR__ . '/../config/database.php';

echo "Starting Database Authentication Seeder...\n";

try {
    $db = Database::connect();
    
    // Clear existing data safely
    $db->exec("SET FOREIGN_KEY_CHECKS = 0;");
    $db->exec("TRUNCATE TABLE role_permissions;");
    $db->exec("TRUNCATE TABLE permissions;");
    $db->exec("TRUNCATE TABLE roles;");
    // $db->exec("TRUNCATE TABLE users;"); // Caution: only if we want to wipe users
    $db->exec("SET FOREIGN_KEY_CHECKS = 1;");

    // 1. Seed Roles
    $roles = [
        'super_admin'  => 'System Owner / CEO',
        'admin'        => 'Global Administrator',
        'mini_admin'   => 'Regional Administrator',
        'chef_agence'  => 'Agency Manager',
        'branch_manager' => 'Branch Manager',
        'agent'        => 'Logistics Agent',
        'receptionist' => 'Front Desk Receptionist',
        'magasinier'   => 'Warehouse Manager',
        'chauffeur'    => 'Driver / Transporter',
        'cashier'      => 'Cashier',
        'caissier'     => 'Caissier',
        'client'       => 'Standard Customer'
    ];

    $roleIds = [];
    $stmtRole = $db->prepare("INSERT INTO roles (name, description) VALUES (:name, :desc)");
    foreach ($roles as $name => $desc) {
        $stmtRole->execute(['name' => $name, 'desc' => $desc]);
        $roleIds[$name] = $db->lastInsertId();
    }
    echo "✓ Roles inserted.\n";

    // 2. Seed Permissions
    $permissions = [
        'manage_users', 'manage_agencies', 'manage_fleet', 'manage_warehouses',
        'create_parcel', 'update_parcel_status', 'delete_parcel',
        'create_mission', 'load_manifest', 'update_mission',
        'view_dashboard', 'view_reports', 'manage_settings'
    ];

    $permIds = [];
    $stmtPerm = $db->prepare("INSERT INTO permissions (name) VALUES (:name)");
    foreach ($permissions as $name) {
        $stmtPerm->execute(['name' => $name]);
        $permIds[$name] = $db->lastInsertId();
    }
    echo "✓ Permissions inserted.\n";

    // 3. Map Role Permissions (Example setup)
    $stmtRolePerm = $db->prepare("INSERT INTO role_permissions (role_id, permission_id) VALUES (:rid, :pid)");
    
    // Super Admin gets everything
    foreach ($permIds as $pid) {
        $stmtRolePerm->execute(['rid' => $roleIds['super_admin'], 'pid' => $pid]);
    }
    // Chauffeur gets specific things
    $stmtRolePerm->execute(['rid' => $roleIds['chauffeur'], 'pid' => $permIds['update_mission']]);
    $stmtRolePerm->execute(['rid' => $roleIds['chauffeur'], 'pid' => $permIds['update_parcel_status']]);

    // Magasinier gets warehouse and manifest things
    $stmtRolePerm->execute(['rid' => $roleIds['magasinier'], 'pid' => $permIds['manage_warehouses']]);
    $stmtRolePerm->execute(['rid' => $roleIds['magasinier'], 'pid' => $permIds['load_manifest']]);

    // Branch manager — operational branch portal
    if (isset($roleIds['branch_manager'])) {
        foreach (['view_dashboard', 'view_reports', 'create_parcel', 'update_parcel_status', 'create_mission', 'update_mission', 'load_manifest'] as $perm) {
            if (isset($permIds[$perm])) {
                $stmtRolePerm->execute(['rid' => $roleIds['branch_manager'], 'pid' => $permIds[$perm]]);
            }
        }
    }

    // Agent / receptionist — front desk portal
    foreach (['agent', 'receptionist'] as $agentRole) {
        if (!isset($roleIds[$agentRole])) {
            continue;
        }
        foreach (['view_dashboard', 'create_parcel', 'update_parcel_status'] as $perm) {
            if (isset($permIds[$perm])) {
                $stmtRolePerm->execute(['rid' => $roleIds[$agentRole], 'pid' => $permIds[$perm]]);
            }
        }
    }

    // Cashier — payments portal (no parcel/delivery permissions)
    foreach (['cashier', 'caissier'] as $cashierRole) {
        if (!isset($roleIds[$cashierRole])) {
            continue;
        }
        foreach (['view_dashboard', 'view_reports'] as $perm) {
            if (isset($permIds[$perm])) {
                $stmtRolePerm->execute(['rid' => $roleIds[$cashierRole], 'pid' => $permIds[$perm]]);
            }
        }
    }
    
    echo "✓ Role-Permissions mapped.\n";

    // 4. Seed Users
    // Check if users already exist to prevent duplicate key errors on email
    $userCount = $db->query("SELECT count(*) FROM users")->fetchColumn();
    if ($userCount == 0) {
        $stmtUser = $db->prepare("
            INSERT INTO users (role_id, first_name, last_name, email, password_hash, status)
            VALUES (:role_id, :first_name, :last_name, :email, :password_hash, 'active')
        ");

        $defaultPassword = password_hash('password123', PASSWORD_DEFAULT);

        foreach ($roles as $name => $desc) {
            $stmtUser->execute([
                'role_id'       => $roleIds[$name],
                'first_name'    => ucfirst($name),
                'last_name'     => 'User',
                'email'         => $name . '@colistrak.com',
                'password_hash' => $defaultPassword
            ]);
        }
        echo "✓ Test Users created (Password: password123).\n";
    } else {
        echo "- Users already exist. Skipping user seeding.\n";
    }

    echo "\nSeeding Completed Successfully!\n";

} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}
