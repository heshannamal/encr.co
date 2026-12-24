# Encore Cloud desktop storage

The new `/dav/` endpoint presents one virtual drive:

```
My Drive/       Current user's personal storage
Encore Media/  Only media folders granted to this user (plus navigable ancestors)
```

Connect with the **Encore Cloud email address and password**, not cPanel Web Disk credentials. Existing cPanel connections and accounts are unchanged. This endpoint reads the existing `encore_media_permissions` records on every request: inactive/expired grants disappear, edit permits upload/replacement, and delete is checked separately. A media move requires edit and delete on the source and edit on the destination. A read-only personal profile cannot modify My Drive. Inactive users, suspended/disabled profiles, and users without `view file storage` cannot connect (the website's user-1 administrative exception is retained).

## Deploy

1. Install the committed Composer lock file, including `sabre/dav` 4.7.1 and its dependencies. The existing application's PHP constraint and legacy dependencies still conflict with PHP 8.4; in the current environment installation uses `composer install --ignore-platform-req=php`. This bypass is not a claim of full PHP 8.4 compatibility. No platform constraints were changed by this feature.
2. Run the existing storage migrations if not already deployed. This feature adds no database tables. Back up the database before applying any outstanding project migrations; do not blindly migrate unrelated pending features.
3. Deploy Laravel on the server that can read the cPanel files, or mount that filesystem securely. Set `USER_STORAGE_LOCAL_ROOT_PATH` to the cPanel home directory and `USER_STORAGE_ENCORE_MEDIA_DIRECTORY` to the correct media directory relative to that home. Personal profile directories must be disjoint from Encore Media. A Linux server path in `.env` does not mount it on Windows/WAMP.
4. Configure:

   ```dotenv
   USER_STORAGE_DAV_ENABLED=true
   USER_STORAGE_DAV_ALLOW_HTTP=false
   USER_STORAGE_LOCAL_ROOT_PATH=/home/YOUR_CPANEL_USER
   USER_STORAGE_ENCORE_MEDIA_DIRECTORY="enco-cloud/Encore Media"
   ```

5. Run `php artisan config:clear` and `php artisan route:clear`. Ensure PHP can write `storage/framework/webdav` and the actual storage directories. Keep PHP `display_errors=Off` and `log_errors=On`; printed dependency warnings corrupt DAV XML and file downloads. PHP 8.4 currently produces deprecations in legacy application dependencies.
6. Serve the endpoint over HTTPS with a valid certificate. Forward the Authorization, Destination, Depth, If, Lock-Token, and Range headers, and permit OPTIONS, PROPFIND, PROPPATCH, GET, HEAD, PUT, MKCOL, DELETE, MOVE, COPY, LOCK, and UNLOCK. The root `.htaccess` excludes DAV from its trailing-slash redirect. Do not put this route inside Laravel's browser session/CSRF middleware.
7. Set upload/request limits and timeouts on PHP, the web server, and any proxy for the desired maximum file size. DAV uploads stream to a temporary file; HTTP PUT is not a browser multipart/chunked upload session.
8. Connect to `https://YOUR_SITE/dav/`, including the deployment subdirectory if applicable. Use the website password. In Windows File Explorer, choose **This PC → Add a network location**. If the Windows WebClient component is unavailable or unsuitable for large files, use a WebDAV client. The storage and media pages show the address when enabled.

Only set `USER_STORAGE_DAV_ALLOW_HTTP=true` for an isolated local development environment with test credentials. Basic authentication must use TLS on a real network. DAV uses this deployment's configured database; it deliberately does not honor the browser's global `selected_db` cache. Multi-database deployments need separate host/configuration boundaries before enabling DAV.

## Implemented behavior and limits

- The DAV root and My Drive directories expose `DAV:quota-used-bytes` and `DAV:quota-available-bytes` from the signed-in user's storage profile, using the same usage snapshot as the dashboard. Remaining space is clamped to zero when usage exceeds the quota. Encore Media does not advertise the personal quota. Windows' built-in WebDAV redirector may still display local/cached disk capacity instead of these properties; the Explorer capacity bar is not authoritative. Check the Encore Cloud dashboard for the user's allowed size.

- DAV listings, downloads, HEAD/ranges/ETags, file PUT/replacement, MKCOL, DELETE-to-trash, rename/move within a mount, file COPY, and persistent LOCK/UNLOCK.
- Shared folder visibility and operations use `EncoreMediaService`. Permissions are not copied into cPanel and do not grant access through the old direct cPanel endpoint.
- Personal writes update the existing file index, retain versions when enabled, enforce file-size/type/quota rules, and record activity. Staging requires physical quota headroom; a near-full drive can reject replacement even when the final file would fit.
- Shared media writes use media permissions and file-size/type limits; personal quotas do not apply to the shared library. Shared media has no version history in the existing service. Deleted media uses its existing `.trash` behavior.
- Mounted roots, hidden paths, symlinks, traversal, and transfers across My Drive/Encore Media are rejected. Folder COPY and MOVE/COPY over an existing target are intentionally rejected before deleting anything. Replace a file using PUT. Desktop programs that save by renaming a temporary file over an existing file may require downloading/editing/uploading instead. Office editing is not claimed as fully compatible.
- Locks on shared media apply across users; personal locks are isolated by user. A local file gate serializes DAV requests and returns 503 with Retry-After when busy. This is a single-server implementation; multi-server deployments need shared locking. The existing browser and direct cPanel writers do not honor DAV locks, so simultaneous editing through those channels can conflict.
- Revocation stops future requests; it cannot recall bytes already downloaded or an already-started response.
- No migration of existing cPanel credentials, remote mounting, production configuration, or live hosting changes is performed by installing this code.

## Verification

Run the isolated suite on PHP 8.4:

```powershell
php -d error_reporting=22527 -d xdebug.mode=off vendor/phpunit/phpunit/phpunit tests/Feature/StorageDavTest.php --no-coverage
```

It uses SQLite in memory and random temporary directories, not the project's live database. After deployment, connect two test users through your actual Windows client; verify allowed and denied folders, upload, download, rename, delete/trash, locks, and immediate share revocation. Existing browser/direct cPanel access must also be reviewed when changing sharing policies.
