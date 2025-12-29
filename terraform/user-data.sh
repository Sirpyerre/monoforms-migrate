#!/bin/bash
set -e

# Set hostname
hostnamectl set-hostname ${hostname}

# Update system
export DEBIAN_FRONTEND=noninteractive
apt-get update
apt-get upgrade -y

# Install basic utilities
apt-get install -y \
  curl \
  wget \
  git \
  vim \
  htop \
  unzip \
  software-properties-common \
  ufw \
  fail2ban

# Configure UFW firewall (redundant with DO firewall, but good practice)
ufw --force enable
ufw default deny incoming
ufw default allow outgoing
ufw allow 22/tcp   # SSH
ufw allow 80/tcp   # HTTP
ufw allow 443/tcp  # HTTPS
ufw allow 443/udp  # HTTP/3 QUIC

# Configure fail2ban for SSH protection
systemctl enable fail2ban
systemctl start fail2ban

# Create deploy user
useradd -m -s /bin/bash -G sudo deploy || true
mkdir -p /home/deploy/.ssh
chmod 700 /home/deploy/.ssh

# Set up automatic security updates
apt-get install -y unattended-upgrades
dpkg-reconfigure --priority=low unattended-upgrades

# Disable root login via SSH
sed -i 's/PermitRootLogin yes/PermitRootLogin no/' /etc/ssh/sshd_config
systemctl restart sshd

# Log completion
echo "User data script completed at $(date)" > /var/log/user-data-completion.log
