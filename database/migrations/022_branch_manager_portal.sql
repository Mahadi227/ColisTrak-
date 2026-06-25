-- ColisTrak — Branch Manager role and permissions
SET NAMES utf8mb4;

INSERT INTO roles (name, slug, description, is_system)
SELECT 'branch_manager', 'branch_manager', 'Branch Manager — single branch portal', 1
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM roles WHERE slug = 'branch_manager' OR name = 'branch_manager');

-- Core permissions for branch managers (idempotent via IGNORE)
INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id
FROM roles r
CROSS JOIN permissions p
WHERE r.slug = 'branch_manager'
  AND p.name IN (
    'view_dashboard', 'view_reports', 'create_parcel', 'update_parcel_status',
    'create_mission', 'update_mission', 'load_manifest'
  );

-- Sample branch manager on Cocody Branch (if agencies + users exist)
UPDATE users u
JOIN roles r ON r.id = u.role_id
SET u.role_id = (SELECT id FROM roles WHERE slug = 'branch_manager' LIMIT 1),
    u.agency_id = (SELECT id FROM agencies WHERE code = 'AG-CCD1' LIMIT 1)
WHERE r.name = 'chef_agence'
  AND u.email = 'chef_agence@colistrak.com'
  AND EXISTS (SELECT 1 FROM agencies WHERE code = 'AG-CCD1')
  AND EXISTS (SELECT 1 FROM roles WHERE slug = 'branch_manager');
