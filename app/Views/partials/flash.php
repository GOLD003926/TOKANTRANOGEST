<?php $messages = flash_messages(); ?>
<?php if ($messages !== []): ?>
    <div class="flash-messages" aria-live="polite">
        <?php foreach ($messages as $message): ?>
            <div class="alert alert-<?= h($message["type"]) ?>"><?= h($message["message"]) ?></div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
