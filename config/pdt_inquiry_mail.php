<?php
return [
 'enabled'=>(bool)env('PDT_INQUIRY_IMAP_ENABLED',false),
 'host'=>env('PDT_INQUIRY_IMAP_HOST'),
 'port'=>(int)env('PDT_INQUIRY_IMAP_PORT',993),
 'encryption'=>env('PDT_INQUIRY_IMAP_ENCRYPTION','ssl'),
 'username'=>env('PDT_INQUIRY_IMAP_USERNAME'),
 'password'=>env('PDT_INQUIRY_IMAP_PASSWORD'),
 'folder'=>env('PDT_INQUIRY_IMAP_FOLDER','INBOX'),
 'reply_to'=>env('PDT_INQUIRY_REPLY_TO'),
 'message_id_domain'=>env('PDT_INQUIRY_MESSAGE_ID_DOMAIN','encr.co'),
 'initial_lookback_days'=>(int)env('PDT_INQUIRY_IMAP_LOOKBACK_DAYS',14),
];
