# Deployment Guide - Monoforms Production

Complete guide for deploying Monoforms to Digital Ocean using Infrastructure as Code (IaC).

## Table of Contents

1. [Prerequisites](#prerequisites)
2. [Infrastructure Provisioning (Terraform)](#infrastructure-provisioning)
3. [Server Configuration (Ansible)](#server-configuration)
4. [Drupal Deployment](#drupal-deployment)
5. [SSL Configuration](#ssl-configuration)
6. [Continuous Deployment](#continuous-deployment)
7. [Maintenance](#maintenance)
8. [Troubleshooting](#troubleshooting)

---

## Prerequisites

### Required Tools

```bash
# Terraform
brew install terraform  # macOS
# or download from: https://www.terraform.io/downloads

# Ansible
pip3 install ansible

# Digital Ocean CLI (optional but recommended)
brew install doctl  # macOS
doctl auth init
```

### Required Accounts & Credentials

1. **Digital Ocean Account**
   - Sign up: https://digitalocean.com
   - Get $200 credit: https://try.digitalocean.com/freetrialoffer/
   - Create API token: https://cloud.digitalocean.com/account/api/tokens

2. **SSH Key**
   ```bash
   # Generate if you don't have one
   ssh-keygen -t rsa -b 4096 -C "admin@monoforms.com"
   # Add to DO: https://cloud.digitalocean.com/account/security
   ```

3. **Domain Name**
   - Point nameservers to Digital Ocean
   - NS1: ns1.digitalocean.com
   - NS2: ns2.digitalocean.com
   - NS3: ns3.digitalocean.com

---

## Infrastructure Provisioning

### Step 1: Configure Terraform

```bash
cd terraform/

# Copy example variables
cp terraform.tfvars.example terraform.tfvars

# Edit with your settings
vim terraform.tfvars
```

**terraform.tfvars:**
```hcl
do_token     = "your-digitalocean-api-token"
project_name = "monoforms"
environment  = "production"
region       = "nyc3"
droplet_size = "s-1vcpu-1gb"  # $6/month
domain_name  = "monoforms.com"
enable_backups = false  # Set true when budget allows
```

### Step 2: Initialize and Apply

```bash
# Initialize Terraform
terraform init

# Preview changes
terraform plan

# Create infrastructure
terraform apply
# Type 'yes' to confirm

# Save outputs
terraform output > ../outputs.txt
```

### Step 3: Verify Infrastructure

```bash
# Get droplet IP
terraform output ipv4_address

# Test SSH connection
ssh root@<DROPLET_IP>
```

**Expected Cost:** $6/month

---

## Server Configuration

### Step 1: Configure Ansible Inventory

```bash
cd ../ansible/

# Set droplet IP
export DROPLET_IP=$(cd ../terraform && terraform output -raw ipv4_address)

# Verify inventory
ansible-inventory --list
```

### Step 2: Test Connection

```bash
# Ping server
ansible production -m ping

# Expected output:
# monoforms-production-web | SUCCESS => {
#     "ping": "pong"
# }
```

### Step 3: Run Provisioning Playbook

```bash
# Run complete provisioning (takes ~10-15 minutes)
ansible-playbook playbook.yml

# Or run specific roles only:
ansible-playbook playbook.yml --tags common
ansible-playbook playbook.yml --tags mariadb
ansible-playbook playbook.yml --tags nginx
```

### Step 4: Verify Services

```bash
# SSH into server
ssh root@$DROPLET_IP

# Check services
systemctl status nginx
systemctl status php8.3-fpm
systemctl status mariadb
systemctl status redis-server

# All should show "active (running)"
```

---

## Drupal Deployment

### Step 1: Clone Repository

```bash
# On the server
cd /var/www/html
git clone https://github.com/yourusername/monoforms-migration.git .
chown -R deploy:www-data /var/www/html
```

### Step 2: Install Dependencies

```bash
# As deploy user
su - deploy
cd /var/www/html

# Install Composer dependencies
composer install --no-dev --optimize-autoloader
```

### Step 3: Configure Drupal

```bash
# Copy settings file
cp web/sites/default/default.settings.php web/sites/default/settings.php

# Edit settings
vim web/sites/default/settings.php
```

**Add database configuration:**
```php
$databases['default']['default'] = [
  'database' => 'drupal',
  'username' => 'drupal',
  'password' => 'your-mysql-drupal-password',
  'host' => 'localhost',
  'port' => '3306',
  'driver' => 'mysql',
  'prefix' => '',
  'collation' => 'utf8mb4_general_ci',
];
```

### Step 4: Import Database

```bash
# Upload database dump
scp backup.sql.gz root@$DROPLET_IP:/tmp/

# On server
gunzip /tmp/backup.sql.gz
drush sql:cli < /tmp/backup.sql

# Or use drush directly
drush sql:sync @local @production
```

### Step 5: Import Configuration

```bash
drush config:import -y
drush cache:rebuild
```

### Step 6: Set Permissions

```bash
chmod 755 web/sites/default
chmod 644 web/sites/default/settings.php
chown -R www-data:www-data web/sites/default/files
```

---

## SSL Configuration

### Obtain Let's Encrypt Certificate

```bash
# On the server
certbot --nginx -d monoforms.com -d www.monoforms.com

# Follow prompts:
# - Enter email: admin@monoforms.com
# - Agree to TOS: Yes
# - Redirect HTTP to HTTPS: Yes
```

### Verify SSL

```bash
# Test SSL
curl -I https://monoforms.com

# Should return: HTTP/2 200

# Check certificate
certbot certificates
```

### Test Auto-Renewal

```bash
# Dry run
certbot renew --dry-run

# Certificate will auto-renew via cron
```

---

## Continuous Deployment

### Setup GitHub Secrets

Go to: `https://github.com/yourusername/monoforms-migration/settings/secrets/actions`

Add secrets:
```
SSH_PRIVATE_KEY = <your-private-ssh-key>
SERVER_IP = <droplet-ip>
SERVER_USER = deploy
APP_ROOT = /var/www/html
```

### Deploy via GitHub Actions

```bash
# Push to main branch
git push origin main

# GitHub Actions will automatically:
# 1. Run tests
# 2. Build application
# 3. Deploy to production
# 4. Run database updates
# 5. Import configuration
# 6. Clear caches
```

### Manual Deployment

```bash
# On the server
/usr/local/bin/deploy-drupal
```

---

## Maintenance

### Daily Backups

Automatic backups run daily at 2 AM:

```bash
# Check backups
ls -lh /var/backups/drupal/

# Manual backup
/usr/local/bin/backup-drupal
```

### Restore from Backup

```bash
# List backups
ls -lh /var/backups/drupal/

# Restore database
gunzip -c /var/backups/drupal/database-2025-01-15_02-00-00.sql.gz | drush sql:cli

# Restore files
tar -xzf /var/backups/drupal/files-2025-01-15_02-00-00.tar.gz -C web/sites/default/

# Clear cache
drush cache:rebuild
```

### Update Drupal

```bash
# On the server
cd /var/www/html

# Update composer packages
composer update drupal/core-recommended --with-dependencies

# Run database updates
drush updatedb -y

# Clear cache
drush cache:rebuild
```

### Monitor Performance

```bash
# Check resource usage
htop

# Check disk space
df -h

# Check Nginx logs
tail -f /var/log/nginx/monoforms-access.log

# Check PHP-FPM status
curl http://localhost/fpm-status

# Check MySQL performance
mysql -u root -p -e "SHOW PROCESSLIST;"
```

---

## Troubleshooting

### Site Not Loading

```bash
# Check Nginx
systemctl status nginx
nginx -t

# Check PHP-FPM
systemctl status php8.3-fpm

# Check logs
tail -f /var/log/nginx/monoforms-error.log
tail -f /var/log/php8.3-fpm.log
```

### Database Issues

```bash
# Check MariaDB
systemctl status mariadb

# Check connections
mysql -u drupal -p -e "SHOW PROCESSLIST;"

# Optimize tables
drush sql:query "OPTIMIZE TABLE cache_*"
```

### Performance Issues

```bash
# Clear all caches
drush cache:rebuild

# Clear Redis
redis-cli FLUSHALL

# Clear Nginx cache
rm -rf /var/cache/nginx/fastcgi/*
systemctl reload nginx

# Check slow queries
tail -f /var/log/mysql/slow-query.log
```

### Out of Memory

```bash
# Check memory usage
free -h

# Restart services
systemctl restart php8.3-fpm
systemctl restart mariadb

# Consider upgrading droplet to $12/month (2GB RAM)
```

---

## Cost Optimization

### Current Setup ($6/month)
- Droplet: s-1vcpu-1gb ($6)
- Total: $6/month

### Growing ($12/month)
```bash
# Upgrade droplet
cd terraform/
vim terraform.tfvars
# Change: droplet_size = "s-1vcpu-2gb"
terraform apply
```

### Scaling ($27/month)
```bash
# Enable backups
enable_backups = true

# Larger droplet
droplet_size = "s-2vcpu-2gb"

terraform apply
```

---

## Support

- **Digital Ocean Docs**: https://docs.digitalocean.com
- **Drupal Docs**: https://www.drupal.org/docs
- **Terraform Docs**: https://www.terraform.io/docs
- **Ansible Docs**: https://docs.ansible.com

For issues, check logs first:
```bash
# All errors in one place
journalctl -xe
```
