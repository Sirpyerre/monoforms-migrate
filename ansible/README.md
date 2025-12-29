# Ansible Configuration for Monoforms

Ansible playbooks for configuring production server with optimized LEMP stack.

## Architecture

**Stack Components:**
- **OS:** Ubuntu 24.04 LTS
- **Web Server:** Nginx (HTTP/3, Brotli, HTTP/2)
- **Application:** PHP 8.3-FPM (Opcache + JIT enabled)
- **Database:** MariaDB 10.11 (optimized for 1GB RAM)
- **Cache:** Redis (64MB, LRU eviction)

**Optimizations:**
- Opcache with JIT compilation
- Redis for Drupal caching
- Brotli compression (better than gzip)
- HTTP/3 over QUIC
- FastCGI caching
- Low memory footprint

## Roles

### common
- System updates and security
- UFW firewall configuration
- fail2ban for SSH protection
- Automatic security updates
- Sysctl optimizations
- Deploy user creation

### mariadb
- MariaDB 10.11 installation
- Low-memory optimization (128MB InnoDB buffer)
- Database and user creation
- Security hardening
- Slow query logging

### redis
- Redis server installation
- 64MB memory limit
- LRU eviction policy
- PHP Redis extension

### php
- PHP 8.3-FPM installation
- Opcache with JIT enabled
- APCu user cache
- Composer installation
- Production-optimized settings

### nginx
- Nginx mainline installation
- HTTP/3 and QUIC support
- Brotli compression
- Drupal-optimized configuration
- FastCGI caching
- SSL/TLS with modern ciphers

### drupal
- Application directory structure
- Deployment scripts
- Backup scripts (daily cron)
- Drush installation
- Permission management

## Quick Start

### Prerequisites

```bash
# Install Ansible
pip3 install ansible

# Verify installation
ansible --version
```

### Configuration

1. **Set server IP**
   ```bash
   export DROPLET_IP=<your-server-ip>
   ```

2. **Edit inventory** (optional)
   ```bash
   vim inventory/hosts.yml
   ```

3. **Test connection**
   ```bash
   ansible production -m ping
   ```

### Run Playbook

```bash
# Complete server provisioning
ansible-playbook playbook.yml

# Specific role only
ansible-playbook playbook.yml --tags nginx

# Check mode (dry run)
ansible-playbook playbook.yml --check
```

## Variables

Edit `inventory/hosts.yml` to customize:

```yaml
# Application
app_name: monoforms
app_domain: monoforms.com
app_root: /var/www/html

# PHP
php_version: "8.3"
php_memory_limit: "256M"

# MariaDB
mysql_root_password: "strong-password"
mysql_innodb_buffer_pool_size: "128M"

# Redis
redis_maxmemory: "64mb"
redis_maxmemory_policy: "allkeys-lru"

# Nginx
nginx_worker_processes: 1
nginx_client_max_body_size: "64M"
```

## Tags

Run specific parts of the playbook:

```bash
# Security only
ansible-playbook playbook.yml --tags security

# Database only
ansible-playbook playbook.yml --tags database

# Web server only
ansible-playbook playbook.yml --tags nginx,php

# Application only
ansible-playbook playbook.yml --tags drupal
```

## Performance Tuning

### For 1GB RAM (Default - $6/mo)
Current settings are optimized for 1GB RAM.

### For 2GB RAM ($12/mo)
Edit `inventory/hosts.yml`:
```yaml
php_memory_limit: "512M"
mysql_innodb_buffer_pool_size: "256M"
mysql_max_connections: 100
redis_maxmemory: "128mb"
nginx_worker_processes: 2
```

### For 4GB RAM ($24/mo)
```yaml
php_memory_limit: "1024M"
mysql_innodb_buffer_pool_size: "512M"
mysql_max_connections: 200
redis_maxmemory: "256mb"
nginx_worker_processes: 4
```

## Deployment Scripts

After running the playbook, these scripts are available:

### Deploy Drupal
```bash
/usr/local/bin/deploy-drupal
```
- Enables maintenance mode
- Pulls latest code
- Runs composer install
- Updates database
- Imports configuration
- Clears caches
- Disables maintenance mode

### Backup Drupal
```bash
/usr/local/bin/backup-drupal
```
- Backs up database (gzipped)
- Backs up files directory
- Backs up codebase
- Removes old backups (7 days retention)

## Maintenance

### Update server packages
```bash
ansible-playbook playbook.yml --tags common
```

### Reconfigure Nginx
```bash
ansible-playbook playbook.yml --tags nginx
```

### Optimize MariaDB
```bash
ansible-playbook playbook.yml --tags mariadb
```

## Monitoring

### Check Services
```bash
# All services status
ansible production -a "systemctl status nginx php8.3-fpm mariadb redis-server"

# Resource usage
ansible production -a "free -h"
ansible production -a "df -h"
```

### Logs
```bash
# Nginx
ansible production -a "tail -n 50 /var/log/nginx/monoforms-error.log"

# PHP-FPM
ansible production -a "tail -n 50 /var/log/php8.3-fpm.log"

# MariaDB slow queries
ansible production -a "tail -n 50 /var/log/mysql/slow-query.log"
```

## Troubleshooting

### Playbook fails
```bash
# Verbose output
ansible-playbook playbook.yml -vvv

# Start from specific task
ansible-playbook playbook.yml --start-at-task="Task name"
```

### Connection issues
```bash
# Test raw connection
ansible production -m raw -a "uptime"

# Check SSH
ssh root@$DROPLET_IP
```

### Services not starting
```bash
# Check service status
ansible production -a "systemctl status nginx"

# Check logs
ansible production -a "journalctl -xe"
```

## Security

- UFW firewall enabled (SSH, HTTP, HTTPS only)
- fail2ban protecting SSH
- Automatic security updates
- Root login disabled after first run
- Modern SSL/TLS ciphers only
- Security headers enabled

## Directory Structure

```
ansible/
├── ansible.cfg           # Ansible configuration
├── playbook.yml          # Main playbook
├── inventory/
│   └── hosts.yml         # Server inventory
└── roles/
    ├── common/           # Base system config
    ├── mariadb/          # Database
    ├── redis/            # Cache
    ├── php/              # PHP-FPM
    ├── nginx/            # Web server
    └── drupal/           # Application
```

## Next Steps

After running this playbook:

1. Configure SSL: `certbot --nginx -d monoforms.com`
2. Deploy Drupal code
3. Import database
4. Import configuration
5. Test site

## Support

- Ansible Docs: https://docs.ansible.com
- Best Practices: https://docs.ansible.com/ansible/latest/user_guide/playbooks_best_practices.html
