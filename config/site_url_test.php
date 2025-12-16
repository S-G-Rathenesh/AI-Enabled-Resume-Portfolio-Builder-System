<?php
require_once __DIR__ . '/app.php';

// Small debugging page to show how site_url() and base_url() behave on this server.
header('Content-Type: text/html; charset=utf-8');
?>
<!doctype html>
<html>
<head><meta charset="utf-8"><title>site_url() Test</title></head>
<body style="font-family:Arial,Helvetica,sans-serif;padding:20px">
  <h2>site_url() / base_url() Diagnostics</h2>
  <dl>
    <dt>Detected base_url()</dt>
    <dd><code><?php echo htmlspecialchars(base_url('')); ?></code></dd>
    <dt>site_url('/')</dt>
    <dd><code><?php echo htmlspecialchars(site_url('')); ?></code></dd>
    <dt>Example upload path (site_url)</dt>
    <dd><code><?php echo htmlspecialchars(site_url('uploads/example.html')); ?></code></dd>
    <dt>SERVER variables</dt>
    <dd><pre><?php echo htmlspecialchars(json_encode(array_intersect_key($_SERVER, array_flip(['HTTP_HOST','SERVER_NAME','SERVER_PORT','HTTPS','REQUEST_SCHEME','SCRIPT_NAME'])), JSON_PRETTY_PRINT)); ?></pre></dd>
  </dl>
  <h3>Override port</h3>
  <p>You can override the detected port by setting an environment variable <code>SITE_PORT</code> or adding <code>putenv('SITE_PORT=8080');</code> to your Apache/PHP config.</p>
  <p>For example, in PowerShell before starting Apache you can run:</p>
  <pre>setx SITE_PORT "8080"</pre>
  <p>Then restart Apache and refresh this page.</p>
</body>
</html>
