# Data source for SSH keys (if using existing keys)
data "digitalocean_ssh_keys" "all" {}

# Create a new SSH key if needed
resource "digitalocean_ssh_key" "deployer" {
  count      = length(var.ssh_keys) == 0 ? 1 : 0
  name       = "${var.project_name}-deployer"
  public_key = file("~/.ssh/id_rsa.pub")
}

# Droplet for web + database + cache (all-in-one low-cost setup)
resource "digitalocean_droplet" "web" {
  name   = "${var.project_name}-${var.environment}-web"
  region = var.region
  size   = var.droplet_size
  image  = "ubuntu-24-04-x64"

  # Use provided SSH keys or the created one
  ssh_keys = length(var.ssh_keys) > 0 ? var.ssh_keys : [digitalocean_ssh_key.deployer[0].fingerprint]

  # Enable features
  backups    = var.enable_backups
  monitoring = var.enable_monitoring
  ipv6       = var.enable_ipv6

  # Tags
  tags = var.tags

  # User data for initial setup
  user_data = templatefile("${path.module}/user-data.sh", {
    hostname = "${var.project_name}-${var.environment}-web"
  })

  # Lifecycle
  lifecycle {
    create_before_destroy = true
  }
}

# Firewall rules
resource "digitalocean_firewall" "web" {
  name = "${var.project_name}-${var.environment}-firewall"

  droplet_ids = [digitalocean_droplet.web.id]

  # SSH (port 22)
  inbound_rule {
    protocol         = "tcp"
    port_range       = "22"
    source_addresses = ["0.0.0.0/0", "::/0"]
  }

  # HTTP (port 80)
  inbound_rule {
    protocol         = "tcp"
    port_range       = "80"
    source_addresses = ["0.0.0.0/0", "::/0"]
  }

  # HTTPS (port 443)
  inbound_rule {
    protocol         = "tcp"
    port_range       = "443"
    source_addresses = ["0.0.0.0/0", "::/0"]
  }

  # HTTP/3 QUIC (port 443 UDP)
  inbound_rule {
    protocol         = "udp"
    port_range       = "443"
    source_addresses = ["0.0.0.0/0", "::/0"]
  }

  # Allow all outbound traffic
  outbound_rule {
    protocol              = "tcp"
    port_range            = "1-65535"
    destination_addresses = ["0.0.0.0/0", "::/0"]
  }

  outbound_rule {
    protocol              = "udp"
    port_range            = "1-65535"
    destination_addresses = ["0.0.0.0/0", "::/0"]
  }

  outbound_rule {
    protocol              = "icmp"
    destination_addresses = ["0.0.0.0/0", "::/0"]
  }
}

# Domain records (if managing DNS with DigitalOcean)
resource "digitalocean_domain" "main" {
  count = var.domain_name != "" ? 1 : 0
  name  = var.domain_name
}

resource "digitalocean_record" "root" {
  count  = var.domain_name != "" ? 1 : 0
  domain = digitalocean_domain.main[0].id
  type   = "A"
  name   = "@"
  value  = digitalocean_droplet.web.ipv4_address
  ttl    = 3600
}

resource "digitalocean_record" "www" {
  count  = var.domain_name != "" ? 1 : 0
  domain = digitalocean_domain.main[0].id
  type   = "CNAME"
  name   = "www"
  value  = "@"
  ttl    = 3600
}

# IPv6 record
resource "digitalocean_record" "root_ipv6" {
  count  = var.domain_name != "" && var.enable_ipv6 ? 1 : 0
  domain = digitalocean_domain.main[0].id
  type   = "AAAA"
  name   = "@"
  value  = digitalocean_droplet.web.ipv6_address
  ttl    = 3600
}

# Project organization
resource "digitalocean_project" "main" {
  name        = var.project_name
  description = "Monoforms Drupal Blog"
  purpose     = "Web Application"
  environment = var.environment

  resources = [
    digitalocean_droplet.web.urn
  ]
}

# Reserved IP (optional, for easier migrations)
resource "digitalocean_reserved_ip" "web" {
  count  = 0 # Set to 1 if you want a reserved IP (+$4/mo)
  region = var.region
}

resource "digitalocean_reserved_ip_assignment" "web" {
  count      = 0 # Set to 1 if using reserved IP
  ip_address = digitalocean_reserved_ip.web[0].ip_address
  droplet_id = digitalocean_droplet.web.id
}
