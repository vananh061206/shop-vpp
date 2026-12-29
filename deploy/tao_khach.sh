#!/bin/bash
# Chạy trong Azure Cloud Shell:
#   bash deploy/tao_khach.sh <ma> <vung> <link_git> <email> <co|khong: nạp database/init.sql>
set -e
[ $# -eq 5 ] || { sed -n '2,3p' "$0"; exit 1; }
KH=$1; VUNG=$2; REPO=$3; EMAIL=$4; NAP=$5
RG=rg-vpp-$KH; VM=vm-$KH; DB=mysql-vpp-$KH-$RANDOM
read -rsp "Mật khẩu CSDL (8+ ký tự, có chữ hoa, thường, số; không dùng ký tự đặc biệt): " DBPASS; echo
read -rsp "Mật khẩu admin của web (chỉ chữ và số): " ADMINPASS; echo

az group create -n $RG -l $VUNG -o none
az vm create -g $RG -n $VM --image Ubuntu2404 --size Standard_B2ats_v2 \
  --admin-username azureuser --generate-ssh-keys \
  --public-ip-sku Standard --public-ip-address-dns-name vpp-$KH-$RANDOM -o none
az vm open-port -g $RG -n $VM --port 80,443 -o none
IP=$(az vm show -d -g $RG -n $VM --query publicIps -o tsv)
FQDN=$(az vm show -d -g $RG -n $VM --query fqdns -o tsv)

az mysql flexible-server create -g $RG -n $DB -l $VUNG \
  --admin-user vppadmin --admin-password "$DBPASS" \
  --tier Burstable --sku-name Standard_B1ms --storage-size 20 \
  --storage-auto-grow Disabled --version 8.4 --public-access $IP --yes -o none
az mysql flexible-server db create -g $RG -s $DB -d shop_vpp -o none

az vm run-command invoke -g $RG -n $VM --command-id RunShellScript \
  --scripts @"$(dirname "$0")/cai_may_ao.sh" \
  --parameters "$REPO" "$DB.mysql.database.azure.com" "$DBPASS" "$ADMINPASS" "$KH" "$FQDN" "$EMAIL" "$NAP" \
  --query "value[0].message" -o tsv
echo "Website: https://$FQDN"
