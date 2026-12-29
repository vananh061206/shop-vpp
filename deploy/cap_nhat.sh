#!/bin/bash
# Cloud Shell:  bash deploy/cap_nhat.sh <ma>
az vm run-command invoke -g rg-vpp-$1 -n vm-$1 --command-id RunShellScript \
  --scripts @"$(dirname "$0")/cap_nhat_may_ao.sh" --query "value[0].message" -o tsv
