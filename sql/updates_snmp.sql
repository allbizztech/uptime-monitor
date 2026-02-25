-- Add SNMP v3 columns to servers table
ALTER TABLE servers
ADD COLUMN snmp_enabled TINYINT(1) DEFAULT 0,
ADD COLUMN snmp_version ENUM('v1','v2c','v3') DEFAULT 'v3',
ADD COLUMN snmp_sec_level ENUM('noAuthNoPriv','authNoPriv','authPriv') DEFAULT 'authPriv',
ADD COLUMN snmp_auth_protocol ENUM('MD5','SHA') DEFAULT 'SHA',
ADD COLUMN snmp_auth_passphrase VARCHAR(255) NULL,
ADD COLUMN snmp_priv_protocol ENUM('DES','AES') DEFAULT 'AES',
ADD COLUMN snmp_priv_passphrase VARCHAR(255) NULL,
ADD COLUMN snmp_user VARCHAR(255) NULL,
ADD COLUMN snmp_port INT DEFAULT 161,
ADD COLUMN snmp_timeout INT DEFAULT 1000;

-- Create server_metrics table
CREATE TABLE IF NOT EXISTS server_metrics (
    id INT AUTO_INCREMENT PRIMARY KEY,
    server_id INT NOT NULL,
    cpu_usage FLOAT NULL,
    ram_usage FLOAT NULL,
    disk_usage FLOAT NULL,
    uptime BIGINT NULL,
    status ENUM('up','down') DEFAULT 'down',
    latency FLOAT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (server_id) REFERENCES servers(id) ON DELETE CASCADE
);

-- Add index for faster querying of recent metrics
CREATE INDEX idx_server_metrics_server_id_created_at ON server_metrics(server_id, created_at);
