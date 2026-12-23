# E-Commerce Management System on AWS Elastic Beanstalk

Training lab: add and list records with a responsive interface and persistent database. This is a starter application, not a production-ready authenticated service. Do not expose it to untrusted users or store real personal data.

## Architecture
```mermaid
flowchart TD
 U[Browser] --> EB[Elastic Beanstalk / EC2]
 EB --> DB[Database / Amazon RDS]
 EB --> CW[CloudWatch logs]
```
Platform: PHP 8.3 or compatible on AL2023. Database: MySQL.

## 1. Clone
```bash
git clone https://github.com/atulkamble/beanstalk-ecommerce-app.git
cd beanstalk-ecommerce-app
```

## 2. Install prerequisites on macOS
Install Homebrew from https://brew.sh first.
```bash
brew install php composer mysql
brew services start mysql
```

## 3. Install prerequisites on Windows
Use PowerShell and Windows Package Manager. If a package ID is unavailable, use the vendor installer. Restart terminal and verify runtime and database client are on PATH. Start the database Windows service.
```powershell
winget install PHP.PHP.8.3
winget install Composer.Composer
winget install Oracle.MySQL
```

## 4. Create local database
Open mysql -u root -p (or your configured administrator) and execute:
```sql
CREATE DATABASE appdb;
CREATE USER 'appuser'@'localhost' IDENTIFIED BY 'local-change-me';
GRANT ALL ON appdb.* TO 'appuser'@'localhost';
```
Use the sample password only for local disposable labs.

## 5. Manual run on macOS
```bash
export DB_HOST=127.0.0.1 DB_NAME=appdb DB_USER=appuser DB_PASSWORD=local-change-me
composer install
php -S 127.0.0.1:8000 -t public public/index.php
```
## 6. Manual run on Windows (PowerShell)
```powershell
$env:DB_HOST="127.0.0.1"
$env:DB_NAME="appdb"
$env:DB_USER="appuser"
$env:DB_PASSWORD="local-change-me"
composer install
php -S 127.0.0.1:8000 -t public public/index.php
```
Open http://localhost:8000/ and add a sample record. Refresh and verify persistence. Health: http://localhost:8000/health.
Ensure PHP extensions pdo_mysql, mbstring, openssl and fileinfo are enabled. This starter uses Laravel routing components rather than the full Laravel application skeleton.

## 7. Deploy to AWS Elastic Beanstalk (console)
1. Select a region and create a separate RDS MySQL instance, database appdb, in the same VPC as the intended environment. Keep RDS private. Create an application database user with schema permissions; do not use the master user in the app.
2. Open Elastic Beanstalk > Create application > Web server environment. Application name: beanstalk-ecommerce-app. Environment: beanstalk-ecommerce-app-env.
3. Select managed platform PHP 8.3 or compatible on AL2023. Choose Single instance for a low-cost lab. Select the service role and EC2 instance profile (create them with appropriate Elastic Beanstalk managed policies if missing). Choose the VPC/subnets.
4. Prepare source bundle: Build/install locally first. Create the source ZIP with files at its root, not the enclosing directory. Use `git archive --format=zip -o deploy.zip HEAD` for tracked files. Do not include local credentials or dependency folders.
5. Upload deploy.zip as application code. Configure environment properties DB_HOST (RDS endpoint), DB_NAME, DB_USER, DB_PASSWORD. Prefer Secrets Manager environment secret integration on supported platform versions; never commit credentials.
6. Allow inbound 3306 on the RDS security group from the environment EC2 security group only. Ensure outbound and VPC routing permit access.
7. Create environment, wait for health, then open the environment URL and /health. Add a record and verify it persists. Restrict access to trusted lab clients; this sample has no authentication.
8. For load-balanced environments configure process health check path /health. It checks the process, not database readiness.

## 8. AWS CLI verification and updates
Install AWS CLI v2 from https://aws.amazon.com/cli/ and authenticate using an approved profile (e.g. aws configure sso).
```bash
aws sts get-caller-identity
aws elasticbeanstalk describe-environments --application-name beanstalk-ecommerce-app
aws elasticbeanstalk describe-events --environment-name beanstalk-ecommerce-app-env --max-items 10
```
For subsequent releases, rebuild the ZIP, then Console > Environment > Upload and deploy. For CLI releases use an existing private S3 bucket in the same region:
```bash
aws s3 cp deploy.zip s3://YOUR_BUCKET/beanstalk-ecommerce-app/v1.zip
aws elasticbeanstalk create-application-version --application-name beanstalk-ecommerce-app --version-label v1 --source-bundle S3Bucket=YOUR_BUCKET,S3Key=beanstalk-ecommerce-app/v1.zip
aws elasticbeanstalk update-environment --environment-name beanstalk-ecommerce-app-env --version-label v1
```
Replace YOUR_BUCKET and use a unique version label and key per release. Use the same region throughout.

## 9. Troubleshooting
Check Elastic Beanstalk Events and Logs; verify platform/runtime, source ZIP root, database credentials, security groups and local build. A successful /health response does not guarantee DB connectivity.

## 10. Cleanup
```bash
aws elasticbeanstalk terminate-environment --environment-name beanstalk-ecommerce-app-env
```
After termination, separately delete the lab RDS instance (choose snapshot policy deliberately), unused snapshots, uploaded S3 bundles and other lab-only resources. Check billing. RDS, EC2 and load balancers can incur charges.
