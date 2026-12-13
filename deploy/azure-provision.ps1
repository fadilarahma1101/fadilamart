<#
.SYNOPSIS
    Provisioning seluruh resource Microsoft Azure untuk FadilaMart Inventory
    sesuai PRD Bagian 3 (Subscription, Resource Management, Security, Storage, Container).

.EXAMPLE
    .\deploy\azure-provision.ps1 -Location "southeastasia" -PostgresPassword "<StrongPassword!>"
#>

param(
    [string]$Location = "southeastasia",
    [string]$ResourceGroup = "rg-fadilamart-prod",
    [string]$AcrName = "acrfadilamart",
    [string]$AppPlanName = "plan-fadilamart",
    [string]$AppName = "app-fadilamart",
    [string]$PostgresServer = "psql-fadilamart",
    [string]$PostgresAdminUser = "fadilaadmin",
    [Parameter(Mandatory = $true)]
    [string]$PostgresPassword,
    [string]$StorageAccount = "stfadilamart",
    [string]$StorageContainer = "product-photos",
    [string]$KeyVaultName = "kv-fadilamart",
    [string]$AppInsightsName = "appi-fadilamart"
)

$ErrorActionPreference = "Stop"
$Tags = @("project=fadilamart", "owner=fadila", "env=prod")

Write-Host "1. Membuat Resource Group $ResourceGroup di $Location..." -ForegroundColor Cyan
az group create --name $ResourceGroup --location $Location --tags $Tags | Out-Null

Write-Host "2. Membuat Azure Container Registry $AcrName..." -ForegroundColor Cyan
az acr create --resource-group $ResourceGroup --name $AcrName --sku Basic --admin-enabled true --tags $Tags | Out-Null

Write-Host "3. Membuat Azure Database for PostgreSQL Flexible Server $PostgresServer..." -ForegroundColor Cyan
az postgres flexible-server create `
    --resource-group $ResourceGroup `
    --name $PostgresServer `
    --location $Location `
    --admin-user $PostgresAdminUser `
    --admin-password $PostgresPassword `
    --sku-name Standard_B1ms `
    --tier Burstable `
    --version 16 `
    --storage-size 32 `
    --public-access 0.0.0.0 `
    --tags $Tags | Out-Null

az postgres flexible-server db create `
    --resource-group $ResourceGroup `
    --server-name $PostgresServer `
    --database-name fadilamart | Out-Null

Write-Host "4. Membuat Azure Storage Account $StorageAccount & container $StorageContainer..." -ForegroundColor Cyan
az storage account create `
    --resource-group $ResourceGroup `
    --name $StorageAccount `
    --location $Location `
    --sku Standard_LRS `
    --kind StorageV2 `
    --allow-blob-public-access true `
    --tags $Tags | Out-Null

$StorageKey = az storage account keys list `
    --resource-group $ResourceGroup `
    --account-name $StorageAccount `
    --query "[0].value" -o tsv

# Read-only akses blob via URL; upload hanya dilakukan server-side memakai SharedKey.
az storage container create `
    --name $StorageContainer `
    --account-name $StorageAccount `
    --account-key $StorageKey `
    --public-access blob | Out-Null

Write-Host "5. Membuat Azure Key Vault $KeyVaultName dan menyimpan secret..." -ForegroundColor Cyan
az keyvault create `
    --resource-group $ResourceGroup `
    --name $KeyVaultName `
    --location $Location `
    --enable-rbac-authorization false `
    --tags $Tags | Out-Null

$AppKey = "base64:" + [Convert]::ToBase64String((1..32 | ForEach-Object { Get-Random -Minimum 0 -Maximum 256 }))
az keyvault secret set --vault-name $KeyVaultName --name "laravel-app-key" --value $AppKey | Out-Null
az keyvault secret set --vault-name $KeyVaultName --name "postgres-password" --value $PostgresPassword | Out-Null
az keyvault secret set --vault-name $KeyVaultName --name "storage-account-key" --value $StorageKey | Out-Null

Write-Host "6. Membuat App Service Plan & Web App for Containers $AppName..." -ForegroundColor Cyan
az appservice plan create `
    --name $AppPlanName `
    --resource-group $ResourceGroup `
    --is-linux `
    --sku B1 `
    --tags $Tags | Out-Null

az webapp create `
    --resource-group $ResourceGroup `
    --plan $AppPlanName `
    --name $AppName `
    --deployment-container-image-name "$AcrName.azurecr.io/fadilamart:latest" `
    --tags $Tags | Out-Null

az webapp update --resource-group $ResourceGroup --name $AppName --https-only true | Out-Null
az webapp identity assign --resource-group $ResourceGroup --name $AppName | Out-Null

$PrincipalId = az webapp identity show --resource-group $ResourceGroup --name $AppName --query principalId -o tsv
az keyvault set-policy --name $KeyVaultName --object-id $PrincipalId --secret-permissions get list | Out-Null

Write-Host "7. Mengaktifkan Application Insights / Azure Monitor ($AppInsightsName)..." -ForegroundColor Cyan
az monitor app-insights component create `
    --app $AppInsightsName `
    --location $Location `
    --resource-group $ResourceGroup `
    --tags $Tags | Out-Null

Write-Host "8. Mengatur App Settings & referensi Key Vault pada $AppName..." -ForegroundColor Cyan
$VaultUri = "https://$KeyVaultName.vault.azure.net/secrets"
az webapp config appsettings set --resource-group $ResourceGroup --name $AppName --settings `
    WEBSITES_PORT=80 `
    APP_NAME="FadilaMart Inventory" `
    APP_ENV=production `
    APP_DEBUG=false `
    APP_URL="https://$AppName.azurewebsites.net" `
    SESSION_SECURE_COOKIE=true `
    SESSION_DRIVER=database `
    CACHE_STORE=database `
    QUEUE_CONNECTION=database `
    DB_CONNECTION=pgsql `
    DB_HOST="$PostgresServer.postgres.database.azure.com" `
    DB_PORT=5432 `
    DB_DATABASE=fadilamart `
    DB_USERNAME=$PostgresAdminUser `
    DB_SSLMODE=require `
    PHOTO_STORAGE_DRIVER=azure `
    AZURE_STORAGE_ACCOUNT=$StorageAccount `
    AZURE_STORAGE_CONTAINER=$StorageContainer `
    RUN_MIGRATIONS=true `
    RUN_SEEDER=true `
    APP_KEY="@Microsoft.KeyVault(SecretUri=$VaultUri/laravel-app-key)" `
    DB_PASSWORD="@Microsoft.KeyVault(SecretUri=$VaultUri/postgres-password)" `
    AZURE_STORAGE_KEY="@Microsoft.KeyVault(SecretUri=$VaultUri/storage-account-key)" | Out-Null

Write-Host "Selesai! Resource siap di https://$AppName.azurewebsites.net" -ForegroundColor Green
Write-Host "Pengingat Cost Management: buat Budget Alert bulanan melalui Azure Portal > Cost Management + Billing." -ForegroundColor Yellow
