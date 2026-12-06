<?php foreach (flash_messages() as $message): ?>
    <div class="alert alert-<?= h($message["type"]) ?>"><?= h($message["message"]) ?></div>
<?php endforeach; ?>
