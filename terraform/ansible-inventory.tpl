[production]
${host_name} ansible_host=${host_ip} ansible_user=root ansible_python_interpreter=/usr/bin/python3

[production:vars]
ansible_ssh_common_args='-o StrictHostKeyChecking=no'
