# Encore Cloud storage and Webuzo Web Disk

Encore Cloud uses the local mounted filesystem for the browser's My Drive, storage quotas, uploads, file index, shares, trash and Encore Media permissions. Webuzo is the only desktop Web Disk provider. Laravel no longer serves a custom DAV endpoint, has no desktop password authentication, and does not create cPanel accounts.

## Configuration

```dotenv
# Encore Cloud filesystem
USER_STORAGE_DEFAULT_QUOTA_BYTES=16106127360
USER_STORAGE_MAX_UPLOAD_BYTES=5368709120
USER_STORAGE_UPLOAD_CHUNK_BYTES=5242880
USER_STORAGE_BASE_DIRECTORY=enco-cloud
USER_STORAGE_LOCAL_ROOT_PATH=/home/encrec/Encore_Storage
USER_STORAGE_PERSONAL_DIRECTORY=user
USER_STORAGE_ENCORE_MEDIA_DIRECTORY=.
USER_STORAGE_ENCORE_MEDIA_ADMIN_ID=1
USER_STORAGE_SHARE_URL=https://encr.co

# Webuzo Web Disk management
ENCOREDISK_HOST=https://server.encr.co
ENCOREDISK_PORT=2006
ENCOREDISK_API_PORT=2003
ENCOREDISK_USERNAME=encrec
ENCOREDISK_API_KEY=YOUR_ROTATED_API_KEY
ENCOREDISK_DOMAIN=encr.co
ENCOREDISK_API_TIMEOUT=30
ENCOREDISK_ENABLED=false
ENCOREDISK_DATABASE_NAME=your_actual_ec_database_name
ENCOREDISK_ALLOW_WRITE=false
```

The filesystem driver is now always native. Remove USER_STORAGE_DRIVER, USER_STORAGE_DAV_ENABLED, USER_STORAGE_DAV_ALLOW_HTTP, WEBDISK_PROVIDER and any storage-only CPANEL_* variables. The base directory setting is retained for legacy profile mapping and must not be changed arbitrarily. Port 2006 is the desktop server in the supplied configuration; port 2003 is the account-management API. Use your server's actual TLS hostname/port.

## Upgrade

1. Back up the database and put the website in maintenance mode. Keep all existing storage files and profiles. Check independently whether manually created Webuzo accounts need revocation; this migration never touches the remote server.
2. Pull the new code. Import the provided SQL upgrade **or** apply the native credential, Encoredisk binding and retirement migrations in chronological order if they have not already been applied. The SQL also records the equivalent migration history. It can be used on installs that imported earlier SQL files without recording those migrations.
3. Run `composer install` with the project's PHP version to remove the retired SabreDAV packages. Refresh Laravel config and route caches: `php artisan optimize:clear`, `php artisan config:cache`. The old custom desktop route is not registered. Old Laravel desktop password hashes are permanently removed. Existing Webuzo bindings and the website login are unchanged.
4. Test website storage using Storage Management > System Health > Check Connection, and verify the filesystem and share features. Test the Webuzo API using the separate Test Webuzo API action.

## Webuzo account operations

1. Before enabling, obtain the actual installed Webuzo version's end-user account-operation contract. Configure `ENCOREDISK_OPERATIONS_JSON` with `list`, `create`, `password`, `permissions`, `delete`. Each mapping supplies `act`, `parameters` (verified field names to literal scalar values or `$username`, `$account`, `$domain`, `$password`, `$homedir`, `$permissions`, `$real_name`, `$alternate_email` placeholders), `success_path` and `success_value` (exact type and value). List requires a `data_path` pointing to the array of account rows. `ENCOREDISK_ACCOUNT_FIELDS_JSON` must map `account`, `homedir`, `permissions` to their verified row paths. `ENCOREDISK_PERMISSIONS_JSON` maps `read_only` and `read_write` to their distinct verified values. Set `ENCOREDISK_USERNAME_FORMAT` to `local` or `qualified` and `ENCOREDISK_HOME_FORMAT` to `absolute` or `home_relative` only according to observed server behavior. See the service's operation schema comments; no guessed API actions are supplied.
2. On a disposable test account with dummy files, verify all five account operations, exact username/domain, the home directory mapping (inside `/home/encrec`), TLS, PROPFIND authentication and account deletion **without deleting files**. Verify server-side chroot, symlink handling, denial of other users' paths, and denial of internal EC directories/files such as `.uploads`, `.trash`, `.versions` and any other reserved items. Never set these flags based only on API login success. Set `ENCOREDISK_ISOLATION_VERIFIED=true` and `ENCOREDISK_DELETE_PRESERVES_FILES=true` only after verification. For a direct read-write account, also verify server-enforced quotas, blocked extensions, safe write concurrency and filesystem/index compatibility; Laravel restrictions are not automatically enforced on port 2006. Keep `ENCOREDISK_ALLOW_WRITE=false` unless those requirements are independently enforced. Website permissions are unchanged.
3. Use Storage Management > System Health > Test Webuzo API or `/user-storage/admin/encoredisk/check` as user ID 1. The documented read-only API action is `domainmanage`; this does not establish whether account writes or Web Disk logins work. Webuzo documents CLI access at https://www.webuzo.com/docs/api/accessing-enduser-api-with-cli/ and authentication at https://webuzo.com/docs/api/enduser-authentication/.
4. Only after verifying the mappings, correct database, TLS, isolation, permission behavior, and account-only deletion, set ENCOREDISK_ENABLED=true and refresh config. Create Web Disk from Users & Quotas for an enabled user. Webuzo creates the account in the existing personal folder. The password is shown only after the account, home, permissions and remote login have been confirmed. It is never persisted in Laravel's database. If a remote operation fails, Laravel will not create a substitute login.

Existing manually created accounts are not automatically adopted. New accounts must have a unique username on the Webuzo server. Creation, password reset, permission changes and revocation use the Webuzo API exclusively. If creation is ambiguous, inspect the server, remove only an unconfirmed account you have verified belongs to this attempt, and retry Revoke to clear its binding. Never delete the assigned storage folder. Previously confirmed accounts can be revoked through the API; if this fails, the binding remains and a warning is visible.

Use the Connect Desktop Drive dialog for the Webuzo URL and username, or map the same address in Windows This PC or macOS Finder. Direct Webuzo access is to a personal directory only; Laravel's file-sharing, Encore Media grants, blocked extensions, quota and trash/version rules do not automatically apply to it. Keep direct writes disabled unless the server enforces equivalent policies and prevents access to internal directories.

Setting ENCOREDISK_ENABLED=false prevents new account creation/reset but does not automatically revoke already-created Webuzo accounts. The scheduled `storage:reconcile-encoredisk` command runs every five minutes and attempts to revoke bound accounts for suspended/disabled/deleted EC users and reconcile changed permissions. Monitor failures and revoke directly in Webuzo immediately if access cannot be confirmed removed. Do not change bound provider identity, database or directory without verifying/revoking affected accounts first. Use a shared cache with atomic locks for multi-server deployments.

## Tests

Run `vendor/bin/phpunit tests/Feature/StorageManagementTest.php --no-coverage` on a development machine. Tests use SQLite and temporary fixtures, not the live database. The test suite retains the browser upload, sharing, isolation, personal folder, and connection diagnostic tests, and covers disabled-provider refusal and Webuzo-only provisioning/revocation with a mocked remote adapter.
