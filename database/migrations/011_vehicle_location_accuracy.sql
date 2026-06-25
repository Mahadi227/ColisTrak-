-- ColisTrak — GPS accuracy for vehicle_locations (optional Flutter field)

ALTER TABLE vehicle_locations
    ADD COLUMN accuracy_m DECIMAL(8,2) NULL COMMENT 'GPS accuracy in meters' AFTER heading;
