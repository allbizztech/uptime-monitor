ALTER TABLE servers ADD COLUMN http_enabled BOOLEAN DEFAULT 0 AFTER snmp_timeout;
ALTER TABLE servers ADD COLUMN http_url VARCHAR(255) DEFAULT '' AFTER http_enabled;
