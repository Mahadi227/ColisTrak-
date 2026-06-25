-- Agency map coordinates for live fleet map
ALTER TABLE agencies
    ADD COLUMN latitude  DECIMAL(10,8) NULL AFTER city,
    ADD COLUMN longitude DECIMAL(11,8) NULL AFTER latitude;
