-- ColisTrak — Phase 3: full permission catalog + role mappings
SET NAMES utf8mb4;

INSERT IGNORE INTO permissions (name, slug, module, description) VALUES
    ('manage_users', 'manage_users', 'admin', 'Create and manage staff accounts'),
    ('manage_agencies', 'manage_agencies', 'admin', 'Manage agencies and network structure'),
    ('manage_fleet', 'manage_fleet', 'fleet', 'Manage vehicles and fleet operations'),
    ('manage_warehouses', 'manage_warehouses', 'warehouse', 'Manage warehouse operations'),
    ('create_parcel', 'create_parcel', 'parcels', 'Register new parcels'),
    ('update_parcel_status', 'update_parcel_status', 'parcels', 'Update parcel lifecycle status'),
    ('delete_parcel', 'delete_parcel', 'parcels', 'Delete or cancel parcels'),
    ('create_mission', 'create_mission', 'transport', 'Plan transport missions'),
    ('load_manifest', 'load_manifest', 'transport', 'Load and manage manifests'),
    ('update_mission', 'update_mission', 'transport', 'Update mission status'),
    ('view_dashboard', 'view_dashboard', 'core', 'Access operational dashboards'),
    ('view_reports', 'view_reports', 'core', 'View operational reports'),
    ('manage_settings', 'manage_settings', 'admin', 'Manage system settings'),
    ('receive_payment', 'receive_payment', 'cashier', 'Receive customer payments'),
    ('view_payment_reports', 'view_payment_reports', 'cashier', 'View payment reports'),
    ('comm.access', 'comm.access', 'communication', 'Access communication hub'),
    ('comm.chat.send', 'comm.chat.send', 'communication', 'Send chat messages'),
    ('comm.chat.view_all', 'comm.chat.view_all', 'communication', 'View all dispatch threads'),
    ('comm.call.initiate', 'comm.call.initiate', 'communication', 'Initiate voice/video calls'),
    ('comm.call.receive', 'comm.call.receive', 'communication', 'Receive incoming calls'),
    ('comm.call_center.manage', 'comm.call_center.manage', 'communication', 'Manage call center operations'),
    ('comm.support.tickets', 'comm.support.tickets', 'communication', 'Handle support tickets'),
    ('comm.recordings.view', 'comm.recordings.view', 'communication', 'View call recordings'),
    ('comm.analytics.view', 'comm.analytics.view', 'communication', 'View communication analytics');

-- super_admin + admin: full catalog
INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id
FROM roles r
CROSS JOIN permissions p
WHERE r.name IN ('super_admin', 'admin', 'manager')
  AND NOT EXISTS (
      SELECT 1 FROM role_permissions rp
      WHERE rp.role_id = r.id AND rp.permission_id = p.id
  );

-- branch managers
INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id
FROM roles r
CROSS JOIN permissions p
WHERE r.name IN ('branch_manager', 'chef_agence')
  AND p.name IN (
      'view_dashboard', 'view_reports', 'create_parcel', 'update_parcel_status',
      'create_mission', 'update_mission', 'load_manifest',
      'comm.access', 'comm.chat.send', 'comm.chat.view_all',
      'comm.call.initiate', 'comm.call.receive', 'comm.support.tickets',
      'comm.recordings.view', 'comm.analytics.view'
  )
  AND NOT EXISTS (
      SELECT 1 FROM role_permissions rp
      WHERE rp.role_id = r.id AND rp.permission_id = p.id
  );

-- agents / receptionists
INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id
FROM roles r
CROSS JOIN permissions p
WHERE r.name IN ('agent', 'receptionist')
  AND p.name IN (
      'view_dashboard', 'create_parcel', 'update_parcel_status',
      'comm.access', 'comm.chat.send', 'comm.call.initiate', 'comm.call.receive',
      'comm.support.tickets', 'comm.recordings.view'
  )
  AND NOT EXISTS (
      SELECT 1 FROM role_permissions rp
      WHERE rp.role_id = r.id AND rp.permission_id = p.id
  );

-- warehouse staff
INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id
FROM roles r
CROSS JOIN permissions p
WHERE r.name = 'magasinier'
  AND p.name IN (
      'view_dashboard', 'manage_warehouses', 'load_manifest',
      'comm.access', 'comm.chat.send', 'comm.call.initiate', 'comm.call.receive'
  )
  AND NOT EXISTS (
      SELECT 1 FROM role_permissions rp
      WHERE rp.role_id = r.id AND rp.permission_id = p.id
  );

-- drivers
INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id
FROM roles r
CROSS JOIN permissions p
WHERE r.name IN ('chauffeur', 'driver')
  AND p.name IN (
      'update_mission', 'update_parcel_status',
      'comm.access', 'comm.chat.send', 'comm.call.initiate', 'comm.call.receive'
  )
  AND NOT EXISTS (
      SELECT 1 FROM role_permissions rp
      WHERE rp.role_id = r.id AND rp.permission_id = p.id
  );

-- cashiers
INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id
FROM roles r
CROSS JOIN permissions p
WHERE r.name IN ('cashier', 'caissier')
  AND p.name IN (
      'view_dashboard', 'view_reports', 'receive_payment', 'view_payment_reports',
      'comm.access', 'comm.chat.send'
  )
  AND NOT EXISTS (
      SELECT 1 FROM role_permissions rp
      WHERE rp.role_id = r.id AND rp.permission_id = p.id
  );
