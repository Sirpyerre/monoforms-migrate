# Terraform Configuration for Monoforms

This directory contains Terraform configuration for provisioning infrastructure on Digital Ocean.

## Architecture

**Low-Cost Production Setup ($6/month):**
- 1 Droplet (1 vCPU, 1GB RAM, 25GB SSD)
- All-in-one: Web + Database + Cache
- Firewall configured
- Optional: Backups (+$1.20/mo), Reserved IP (+$4/mo)

## Prerequisites

1. **Digital Ocean Account**
   - Sign up at: https://digitalocean.com
   - Get $200 credit: https://try.digitalocean.com/freetrialoffer/

2. **Digital Ocean API Token**
   - Create token: https://cloud.digitalocean.com/account/api/tokens
   - Permissions: Read & Write

3. **Terraform Installed**
   ```bash
   # macOS
   brew install terraform

   # Linux
   wget https://releases.hashicorp.com/terraform/1.6.0/terraform_1.6.0_linux_amd64.zip
   unzip terraform_1.6.0_linux_amd64.zip
   sudo mv terraform /usr/local/bin/
   ```

4. **SSH Key**
   ```bash
   # Generate if you don't have one
   ssh-keygen -t rsa -b 4096 -C "your_email@example.com"
   ```

## Setup

1. **Copy example variables**
   ```bash
   cp terraform.tfvars.example terraform.tfvars
   ```

2. **Edit terraform.tfvars**
   ```bash
   vim terraform.tfvars
   # Add your DO_TOKEN and configure settings
   ```

3. **Initialize Terraform**
   ```bash
   terraform init
   ```

4. **Preview changes**
   ```bash
   terraform plan
   ```

5. **Apply configuration**
   ```bash
   terraform apply
   ```

## Outputs

After successful apply, you'll get:
- Droplet IP address
- SSH connection string
- DNS nameservers (if using DO DNS)
- Ansible inventory configuration
- Estimated monthly cost

## Managing Infrastructure

**View current state:**
```bash
terraform show
```

**Update infrastructure:**
```bash
# Edit terraform.tfvars or *.tf files
terraform plan
terraform apply
```

**Destroy infrastructure:**
```bash
terraform destroy
```

## Cost Optimization

**Phase 1: Starting ($6/mo)**
- Droplet: s-1vcpu-1gb
- Backups: disabled
- Reserved IP: disabled

**Phase 2: Growing ($12/mo)**
- Droplet: s-1vcpu-2gb
- Backups: enabled
- Reserved IP: optional

**Phase 3: Scaling ($27/mo)**
- Droplet: s-2vcpu-2gb
- Backups: enabled
- Reserved IP: enabled
- Consider managed database

## Security

- Firewall configured (SSH, HTTP, HTTPS, HTTP/3)
- fail2ban installed for SSH protection
- Automatic security updates enabled
- Root login disabled via SSH

## Next Steps

After infrastructure is provisioned:
1. Run Ansible playbooks to configure server
2. Deploy Drupal application
3. Configure SSL with Let's Encrypt
4. Set up monitoring and alerts

## Support

- Terraform Docs: https://www.terraform.io/docs
- DigitalOcean API: https://docs.digitalocean.com/reference/api/
- DO Community: https://www.digitalocean.com/community
