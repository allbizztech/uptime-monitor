ALTER TABLE servers ADD COLUMN snmp_community VARCHAR(255) DEFAULT 'public' AFTER snmp_version;
ALTER TABLE servers MODIFY COLUMN snmp_version ENUM('v1','v2c','v3') NOT NULL DEFAULT 'v3';
