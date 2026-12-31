<?php
declare(strict_types=1);
session_name('CHAT_DEMO');
session_set_cookie_params(['httponly' => true, 'samesite' => 'Strict']);
session_start();
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
  <title>Local chat demo</title>
  <link rel="stylesheet" href="style.css">
  <script src="app.js" defer></script>
</head>
<body>
<main>
  <header>
    <p class="eyebrow">PHP + MYSQL LEARNING DEMO</p>
    <h1>Local chat</h1>
    <p>Share messages between local browser sessions. Display names are not verified; this demo has no accounts.</p>
  </header>
  <p id="status" role="status" aria-live="polite">Connecting...</p>
  <section id="join-panel">
    <h2>Choose a display name</h2>
    <form id="join-form">
      <label for="display-name">Display name</label>
      <input id="display-name" maxlength="50" autocomplete="nickname" required>
      <button type="submit">Join chat</button>
    </form>
  </section>
  <section id="chat-panel" hidden>
    <div class="chat-header">
      <h2>Messages</h2>
      <div>Signed in as <strong id="current-name"></strong> <button type="button" id="leave">Change name</button></div>
    </div>
    <p class="hint">Latest 100 messages. Times are shown in the database server's time zone.</p>
    <ol id="messages" aria-label="Recent messages"></ol>
    <form id="message-form">
      <label for="message">Message</label>
      <textarea id="message" rows="3" maxlength="1000" required></textarea>
      <button type="submit" id="send">Send message</button>
    </form>
  </section>
</main>
</body>
</html>
