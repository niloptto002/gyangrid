
<div class="text-center text-muted small my-3">or</div>

<script src="https://accounts.google.com/gsi/client" async defer></script>

<div id="g_id_onload"
     data-client_id="<?= e($GLOBALS['cfg']['google_client_id']) ?>"
     data-callback="onGoogleCredential"
     data-auto_prompt="false">
</div>

<div class="g_id_signin d-flex justify-content-center"
     data-type="standard"
     data-theme="outline"
     data-size="large"
     data-text="continue_with"
     data-width="280">
</div>
