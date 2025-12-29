variable "do_token" {
  description = "Digital Ocean API Token"
  type        = string
  sensitive   = true
}

variable "project_name" {
  description = "Project name"
  type        = string
  default     = "monoforms"
}

variable "environment" {
  description = "Environment (staging, production)"
  type        = string
  default     = "production"
}

variable "region" {
  description = "Digital Ocean region"
  type        = string
  default     = "nyc3" # New York 3 - closest to US/Latin America
}

variable "droplet_size" {
  description = "Droplet size (s-1vcpu-1gb for $6/mo, s-1vcpu-2gb for $12/mo)"
  type        = string
  default     = "s-1vcpu-1gb" # $6/month - 1 vCPU, 1GB RAM, 25GB SSD
}

variable "ssh_keys" {
  description = "List of SSH key fingerprints"
  type        = list(string)
  default     = []
}

variable "domain_name" {
  description = "Domain name for the site"
  type        = string
  default     = "monoforms.com"
}

variable "enable_backups" {
  description = "Enable automated backups (+20% cost)"
  type        = bool
  default     = false # Set to true in production when budget allows
}

variable "enable_monitoring" {
  description = "Enable DO monitoring (free)"
  type        = bool
  default     = true
}

variable "enable_ipv6" {
  description = "Enable IPv6"
  type        = bool
  default     = true
}

variable "tags" {
  description = "Tags to apply to resources"
  type        = list(string)
  default     = ["monoforms", "drupal", "production"]
}
