# Encore Cloud sharing (Laravel 8)

## What is new

- System users: select one or several active users; they receive an in-app notification and optionally an email. Their access appears in Storage > Shared > Shared with me. Senders can find their items under Shared by me.
- Specific emails: enter up to 30 email addresses, separated by commas, semicolons or new lines. Each address receives a separate link. The recipient must verify a six-digit one-time code sent only to that address. Successful verification is valid for the configured browser session duration; sharing changes invalidate the grant.
- Anyone with the link: a bearer link with optional password and expiry.
- Manage access: see recipients, permission, expiry, verification, invitation delivery and download count; copy links, edit permission/expiry, resend and revoke. Sharing again with an internal or email recipient replaces the previous access grant.
- Folder sharing includes nested folders. Preview is limited to supported safe formats. Preview-only prevents the official download endpoint and ZIP downloads, not screenshots or saving displayed content. Unsupported office/archive files need download permission.
- External recipients use a standalone, read-only portal. They cannot navigate to employee pages, private folders or siblings outside the share. No cPanel, Web Disk credentials or new storage volume is required.

## Deploy safely

Deploy during a maintenance window. Back up the application database and existing storage configuration. Keep existing USER_STORAGE_* directory and WebDAV values unchanged.

1. Set the new value in the live application's .env:
   ```env
   USER_STORAGE_SHARE_URL=https://storage.encr.co
   ```
   APP_URL remains https://encr.co. The external portal uses the application's default database, not the dynamic browser database selector. The two domains must use the same application, default database, APP_KEY and storage mount.
2. Pull the updated code and run these two migrations in the application directory (after prior storage migrations have been applied):
   ```bash
   php artisan down
   git pull --ff-only origin main
   php artisan migrate --path=database/migrations/2026_12_29_090000_extend_user_storage_sharing.php --force
   php artisan migrate --path=database/migrations/2026_12_29_090100_add_storage_share_email_templates.php --force
   php artisan config:clear
   php artisan route:clear
   php artisan view:clear
   php artisan up
   ```
   Do not roll back to older application code while email-restricted grants exist. Old code cannot understand these grant types. The migration's down method explicitly revokes email and preview-only shares before removing their security fields and removes the new audit/verification tables; backup first. Do not truncate existing storage tables.

3. Configure storage.encr.co DNS to the same web server and give the subdomain its own TLS certificate. In Webuzo/Apache, set the subdomain document root to:
   ```text
   /home/encrec/public_html/storage_portal
   ```
   The repository contains storage_portal/.htaccess and storage_portal/index.php, following the team_store pattern. Enable mod_rewrite and allow the necessary .htaccess overrides. The portal must never point directly at /home/encrec/Encore_Storage or /data. If Nginx terminates HTTP in front of Apache/PHP, configure its virtual host to route requests through the same portal index.php and ensure Laravel recognizes HTTPS. The portal rejects non-HTTPS requests when the configured URL uses HTTPS.

4. In Storage Management > Global Settings, enable specific-email sharing and public links as appropriate. Existing disabled settings are deliberately preserved. Review default expiry, maximum expiry (3650 allows no expiry), public password requirement, folder download permission, code lifetime/attempts and session duration.
5. In the existing Email Notification Configuration module, verify the two new template keys:
   - key_email_storage_share_invitation
   - key_email_storage_share_otp

   Both use email_Notify()->sendEmailFromTemplate, the configured SMTP transport, and Active / Live mode. To protect verification credentials, these keys only send to the explicitly supplied custom_email; configured CC/BCC lists, organization lists or Test routing are not used. Template bodies can be edited in your existing notification screen. Templates already present with these keys are not overwritten.

## Verify

- On the live domain, share with a second system user and check both directions in Shared.
- Email-share a test file to an email you control, open the link in a private browser, request a code, verify it, and open the file. Confirm wrong/expired codes and forwarded links without the recipient's code fail.
- Create a public link, test optional password, preview/download, expiry and revocation. Confirm changing permissions invalidates earlier verification grants.
- Confirm folders browse correctly, the ZIP download is disabled for preview-only, and the subdomain cannot load employee pages.
- For a local WAMP installation, set USER_STORAGE_SHARE_URL=http://localhost/encr.co (or the configured local virtual host URL) and use the same application path. A local Windows PHP process must still have access to the configured storage filesystem. Linux production paths are not Windows filesystem paths. Use HTTPS on production.
- Test suite: vendor/bin/phpunit tests/Feature/StorageDavTest.php. It uses isolated SQLite and temporary paths.
- Old /storage-share/{token} URLs remain supported for existing public grants; new links use /s/{token}.

For folder ZIP downloads, PHP ZipArchive and sufficient storage free space are required. No storage folders or existing share rows are deleted by the forward migrations.
