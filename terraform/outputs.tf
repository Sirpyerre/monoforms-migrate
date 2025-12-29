output "droplet_id" {
  description = "ID of the created droplet"
  value       = digitalocean_droplet.web.id
}

output "droplet_name" {
  description = "Name of the droplet"
  value       = digitalocean_droplet.web.name
}

output "ipv4_address" {
  description = "Public IPv4 address"
  value       = digitalocean_droplet.web.ipv4_address
}

output "ipv6_address" {
  description = "Public IPv6 address"
  value       = var.enable_ipv6 ? digitalocean_droplet.web.ipv6_address : "IPv6 not enabled"
}

output "droplet_urn" {
  description = "Uniform Resource Name of the droplet"
  value       = digitalocean_droplet.web.urn
}

output "ssh_connection" {
  description = "SSH connection string"
  value       = "ssh root@${digitalocean_droplet.web.ipv4_address}"
}

output "domain_nameservers" {
  description = "DigitalOcean nameservers for domain configuration"
  value = [
    "ns1.digitalocean.com",
    "ns2.digitalocean.com",
    "ns3.digitalocean.com"
  ]
}

output "ansible_inventory" {
  description = "Ansible inventory configuration"
  value = templatefile("${path.module}/ansible-inventory.tpl", {
    host_ip   = digitalocean_droplet.web.ipv4_address
    host_name = digitalocean_droplet.web.name
  })
}

output "estimated_monthly_cost" {
  description = "Estimated monthly cost in USD"
  value       = "Droplet: $6/mo | Backups: ${var.enable_backups ? "$1.20/mo" : "$0"} | Total: ~${var.enable_backups ? "$7.20" : "$6"}/mo"
}
