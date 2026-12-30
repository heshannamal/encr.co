# Encore Cloud desktop storage

The `/dav/` endpoint presents one virtual drive:

```
My Drive/       Current user's personal storage
Encore Media/  Only media folders granted to this user (plus navigable ancestors)
```

On native storage, connect with a **dedicated Web Disk username and password** created in Storage Management. Normal EC website credentials are no longer accepted by native `/dav/`. Legacy cPanel deployments retain their previous authentication behavior and accounts. This endpoint reads the existing `encore_media_permissions` records on every request: inactive/expired grants disappear, edit permits upload/replacement, and delete is checked separately. A media move requires edit and delete on the source and edit on the destination. A native read-only Web Disk account cannot modify either mount, even with a media edit grant. Website permissions are unchanged. Inactive users, suspended/disabled profiles, and users without `view file storage` cannot connect (the website's user-1 administrative exception is retained).

## Deploy

1. Install the committed Composer lock file, including `sabre/dav` 4.7.1 and its dependencies. The current project declares Laravel 8 and PHP ^8.3. Install with the server's PHP runtime and check any locked dependency constraints; a previous environment used `composer install --ignore-platform-req=php` for legacy PHP 8.4 dependency conflicts, which is not a claim of full compatibility. This feature does not change Composer dependencies or platform requirements.
2. Back up the database and apply the existing storage migrations if needed. For an existing native deployment, pull the new code and apply the credential migration before reopening the site and DAV endpoint:

   ```sh
   php artisan migrate --path=database/migrations/2026_12_28_200000_add_native_web_disk_credentials_to_storage_profiles.php --force
   ```

   The migration adds four nullable columns and a unique index to `user_storage_profiles`; it does not delete or relocate files, profiles or permissions. Do not blindly migrate unrelated pending features.
3. Deploy Laravel on the server that can access the storage filesystem, or mount that filesystem securely. Keep the existing working native paths in `.env`. A Linux server path in `.env` does not mount it on Windows/WAMP. For a shared storage root, the private personal directory and saved personal locations are excluded from Encore Media.
4. Configure:

   ```dotenv
   USER_STORAGE_DRIVER=native
   USER_STORAGE_DAV_ENABLED=true
   USER_STORAGE_DAV_ALLOW_HTTP=false
   # Example for Encore's existing bind mount; preserve your working paths:
   USER_STORAGE_LOCAL_ROOT_PATH=/home/encrec/Encore_Storage
   USER_STORAGE_PERSONAL_DIRECTORY=user
   USER_STORAGE_ENCORE_MEDIA_DIRECTORY=.
   ```

5. Run `php artisan config:clear` and `php artisan route:clear`. Ensure PHP can write `storage/framework/webdav` and the actual storage directories. Keep PHP `display_errors=Off` and `log_errors=On`; printed dependency warnings corrupt DAV XML and file downloads. PHP 8.4 currently produces deprecations in legacy application dependencies.
6. Serve the endpoint over HTTPS with a valid certificate. Forward the Authorization, Destination, Depth, If, Lock-Token, and Range headers, and permit OPTIONS, PROPFIND, PROPPATCH, GET, HEAD, PUT, MKCOL, DELETE, MOVE, COPY, LOCK, and UNLOCK. The root `.htaccess` excludes DAV from its trailing-slash redirect. Do not put this route inside Laravel's browser session/CSRF middleware.
7. Set upload/request limits and timeouts on PHP, the web server, and any proxy for the desired maximum file size. DAV uploads stream to a temporary file; HTTP PUT is not a browser multipart/chunked upload session.
8. In Storage → Storage Management → Users & Quotas, click Create Web Disk for the desired active user. Choose a unique username and read/write or read-only access. Leave the password blank to generate one, or supply a different password from the website password (12–72 printable ASCII characters). Copy the one-time displayed credentials and share them through a secure channel. An existing disabled/suspended storage profile must first be enabled. Reset generates or sets a new password; revoke disables only desktop access and preserves files/quota/website access.
9. Connect to `https://YOUR_SITE/dav/`, including the deployment subdirectory if applicable, using the new Web Disk username and password. My Drive's Connect Desktop Drive dialog provides the address and connection instructions. In Windows File Explorer, use **This PC → Map network drive** and choose a drive letter. In macOS Finder use **Go → Connect to Server**. If WebClient is unavailable or unsuitable for large transfers, use a compatible WebDAV drive client. Existing native mappings using website credentials must be updated; clear saved old credentials and reconnect.

The old `/web-disk` browser login is retired; it redirects to the regular Encore Cloud My Drive (normal employee sign-in). A top-level HTML browser visit to the native `/dav/` root also redirects there. Desktop WebDAV requests still authenticate independently using dedicated Web Disk credentials.

No cPanel API credentials or new `.env` variables are required for native Web Disk accounts. Passwords are stored as hashes and are not retrievable. Reset/revoke take effect on subsequent requests, not on bytes already transferred.

Only set `USER_STORAGE_DAV_ALLOW_HTTP=true` for an isolated local development environment with test credentials. Basic authentication must use TLS on a real network. DAV uses this deployment's configured database; it deliberately does not honor the browser's global `selected_db` cache. Multi-database deployments need separate host/configuration boundaries before enabling DAV.

## Implemented behavior and limits

- The DAV root and My Drive directories expose `DAV:quota-used-bytes` and `DAV:quota-available-bytes` from the signed-in user's storage profile, using the same usage snapshot as the dashboard. Remaining space is clamped to zero when usage exceeds the quota. Encore Media does not advertise the personal quota. Windows' built-in WebDAV redirector may still display local/cached disk capacity instead of these properties; the Explorer capacity bar is not authoritative. Check the Encore Cloud dashboard for the user's allowed size.

- DAV listings, downloads, HEAD/ranges/ETags, file PUT/replacement, MKCOL, DELETE-to-trash, rename/move within a mount, file COPY, and persistent LOCK/UNLOCK.
- Shared folder visibility and operations use `EncoreMediaService`. Permissions are not copied into cPanel and do not grant access through the old direct cPanel endpoint.
- Personal writes update the existing file index, retain versions when enabled, enforce file-size/type/quota rules, and record activity. Staging requires physical quota headroom; a near-full drive can reject replacement even when the final file would fit.
- Shared media writes use media permissions and file-size/type limits; personal quotas do not apply to the shared library. Shared media has no version history in the existing service. Deleted media uses its existing `.trash` behavior.
- Mounted roots, hidden paths, symlinks, traversal, and transfers across My Drive/Encore Media are rejected. MOVE/COPY over an existing target is intentionally rejected before deleting anything. Folder COPY supports nested files and empty folders. Replace a file using PUT. Desktop programs that save by renaming a temporary file over an existing file may require downloading/editing/uploading instead. Office editing is not claimed as fully compatible.
- Locks on shared media apply across users; personal locks are isolated by user. A local file gate serializes DAV requests and returns 503 with Retry-After when busy. This is a single-server implementation; multi-server deployments need shared locking. The existing browser and direct cPanel writers do not honor DAV locks, so simultaneous editing through those channels can conflict.
- Revocation stops future requests; it cannot recall bytes already downloaded or an already-started response.
- No migration of existing cPanel credentials, remote mounting, production configuration, or live hosting changes is performed by installing this code. Old profile flags do not automatically create native Web Disk credentials.

## Verification

Run the isolated suite on PHP 8.4:

```powershell
php -d error_reporting=22527 -d xdebug.mode=off vendor/phpunit/phpunit/phpunit tests/Feature/StorageDavTest.php --no-coverage
```

It uses SQLite in memory and random temporary directories, not the project's live database. The suite also covers independent authentication, auto-initialization, hash visibility, duplicate usernames, password reset/revocation without website-password fallback, and read-only media access. After deployment, connect two test users through your actual Windows client; verify allowed and denied folders, upload, download, rename, delete/trash, locks, and immediate share revocation. Existing browser/direct cPanel access must also be reviewed when changing sharing policies.

## Email share history

After a recipient verifies their email using an existing share link, the unlocked page includes **Shared with you**, listing active email-specific shares for that exact address across owners. Expired, revoked, trashed, unavailable and disabled-owner items are excluded. Public and internal-system links do not expose recipient history. Each destination still checks its own token, permissions, filesystem path, and any additional password. The mailbox proof is bound to the isolated share-portal session and its original deadline; it is invalidated if the originating share is revoked, expires, or changes access version. Existing valid per-link OTP grants can be upgraded without extending their deadline. No additional database migration is required for this history.
# Encoredisk / Webuzo desktop provider (optional)

Keep existing native storage settings and the `/dav/` route. Encoredisk is an additional **personal-drive-only** account on Webuzo, never a replacement for the filesystem driver or the application's sharing access checks.

```dotenv
USER_STORAGE_DRIVER=native
WEBDISK_PROVIDER=encoredisk
ENCOREDISK_HOST=https://server.encr.co
ENCOREDISK_PORT=2006
ENCOREDISK_API_PORT=2003
ENCOREDISK_USERNAME=encrec
ENCOREDISK_API_KEY=YOUR_API_KEY
ENCOREDISK_DOMAIN=encr.co
ENCOREDISK_API_TIMEOUT=30
ENCOREDISK_ENABLED=false
ENCOREDISK_DATABASE_NAME=your_actual_ec_database_name
ENCOREDISK_ALLOW_WRITE=false
```

1. Apply `php artisan migrate --path=database/migrations/2026_12_30_210000_add_encoredisk_accounts_to_user_storage_profiles.php --force`, then `php artisan config:clear` and `php artisan config:cache` (and `php artisan route:clear` if routes are cached). Do not truncate profiles or delete files. Set the real API key only in the live `.env` or secret store.
2. As super-admin, open Storage Management > System Health > Test Encoredisk API, or visit `/user-storage/admin/encoredisk/check`. This uses the documented read-only `domainmanage` end-user API on port 2003. A successful check does not prove port 2006 authentication or account creation. From the server terminal, the documented CLI form for the same read-only check is `webuzo --enduser-api --loginAs=encrec --act=domainmanage` (run only with authorized terminal access). See https://webuzo.com/docs/ and https://webuzo.com/docs/cli/.
3. Before enabling, obtain the actual installed Webuzo version's end-user account-operation contract. Configure `ENCOREDISK_OPERATIONS_JSON` with `list`, `create`, `password`, `permissions`, `delete`. Each mapping supplies `act`, `parameters` (verified field names to literal scalar values or `$username`, `$account`, `$domain`, `$password`, `$homedir`, `$permissions`, `$real_name`, `$alternate_email` placeholders), `success_path` and `success_value` (exact type and value). List requires a `data_path` pointing to the array of account rows. `ENCOREDISK_ACCOUNT_FIELDS_JSON` must map `account`, `homedir`, `permissions` to their verified row paths. `ENCOREDISK_PERMISSIONS_JSON` maps `read_only` and `read_write` to their distinct verified values. Set `ENCOREDISK_USERNAME_FORMAT` to `local` or `qualified` and `ENCOREDISK_HOME_FORMAT` to `absolute` or `home_relative` only according to observed server behavior. See the service's operation schema comments; no guessed API actions are supplied.
4. On a disposable test account with dummy files, verify all five account operations, exact username/domain, the home directory mapping (inside `/home/encrec`), TLS, PROPFIND authentication and account deletion **without deleting files**. Verify server-side chroot, symlink handling, denial of other users' paths, and denial of internal EC directories/files such as `.uploads`, `.trash`, `.versions` and any other reserved items. Never set these flags based only on API login success. Set `ENCOREDISK_ISOLATION_VERIFIED=true` and `ENCOREDISK_DELETE_PRESERVES_FILES=true` only after verification. For a direct read-write account, also verify server-enforced quotas, blocked extensions, safe write concurrency and filesystem/index compatibility; native Laravel restrictions are not automatically enforced on port 2006. Keep `ENCOREDISK_ALLOW_WRITE=false` unless those requirements are independently enforced. Native `/dav/` retains its existing permissions.
5. Enable `ENCOREDISK_ENABLED=true` and refresh config. Create Web Disk once from Users & Quotas. The same generated password is used for the two accounts, with native username and either local or qualified Encoredisk username. The service checks the account listing, assigned home and permissions and authenticates to port 2006 before reporting both endpoints verified. Existing native accounts can be linked by resetting the desktop password after enabling. Passwords are not stored in plaintext or logged by the application; verify server-side request logging too.

If a remote operation is unconfirmed, the status and warning remain visible and native credentials may already have changed. Never blindly retry creation after a timeout or adopt a pre-existing account. If creation was never confirmed and the account exists externally, confirm its identity and remove only that login in Webuzo, then use Revoke again to clear the application binding. For confirmed accounts, Revoke removes the remote login after verifying the bound account and directory. Existing files and EC website access remain. Do not delete a profile or switch the driver, database, provider identity or personal root with external accounts still bound. Setting `ENCOREDISK_ENABLED=false` stops new provisioning; it does not revoke existing Webuzo logins.

`storage:reconcile-encoredisk` is scheduled every five minutes to revoke accounts for disabled/deleted users or suspended storage profiles and retry permission reconciliation. Ensure the correct EC database and Laravel scheduler are running, monitor warnings, and immediately revoke at the server if remote revocation cannot be confirmed. This is eventual reconciliation, not synchronous enforcement on the external server. Keep `/dav/` as the recommended connection when EC policies, Encore Media, sharing, quota or immediate account status enforcement matter. Use a shared cache store supporting atomic locks for multi-server deployments.

