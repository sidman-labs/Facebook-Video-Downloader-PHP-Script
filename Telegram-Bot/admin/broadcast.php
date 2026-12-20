<?php
/**
 * @File Name: TG Broadcast - Send Message / Attachment to Bot Users
 * @project: FB2Mate - Facebook Video Downloader
 * @author: Saieed Rahman
 * @copyright: SidMan Labs 2027
 * @description: Broadcast tool for the Telegram bot admin — send a message and/or an uploaded attachment (photo, video or document) to all bot users, a single chat, or a test chat ID. Attachments are uploaded once, reused by file_id and sent in small AJAX batches with live progress.
 */
$pageTitle = 'Broadcast Message';
require_once __DIR__ . '/includes/auth.php';
tg_require_login();
require_once dirname(__DIR__) . '/includes/telegram.php';

$tgPdo     = tg_pdo();
$token     = TG_BOT_TOKEN;
$userCount = 0;

// ── AJAX endpoints: ?ajax=upload  |  ?ajax=batch ──────────────────────────────
$ajaxAction = $_GET['ajax'] ?? null;
if ($ajaxAction !== null) {
    header('Content-Type: application/json; charset=utf-8');
    set_time_limit(0);

    $respond = static function (array $data): void {
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        exit;
    };
    $postString = static function (string $key, string $default = ''): string {
        return isset($_POST[$key]) && is_string($_POST[$key]) ? trim($_POST[$key]) : $default;
    };

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        $respond(['ok' => false, 'error' => 'POST is required.']);
    }
    if (!tg_verify_csrf()) {
        $respond(['ok' => false, 'error' => 'Session expired. Reload the page and try again.']);
    }
    if ($token === '' || strpos($token, 'your_') === 0) {
        $respond(['ok' => false, 'error' => 'Telegram bot token is not configured in tg/includes/config.php.']);
    }

    // ---- Upload attachment once → returns reusable file_id -------------------
    if ($ajaxAction === 'upload') {
        $attachment = $_FILES['attachment'] ?? null;
        $type       = $postString('attach_type');
        $caption    = $postString('message');
        $parseMode  = $postString('parse_mode', 'HTML');
        $uploadChatId = filter_var($_POST['test_chat_id'] ?? null, FILTER_VALIDATE_INT);

        if (!is_array($attachment) || !isset($attachment['error']) || !is_int($attachment['error'])) {
            $requestTooLarge = $attachment === null
                && empty($_POST)
                && empty($_FILES)
                && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0;
            $respond([
                'ok' => false,
                'error' => $requestTooLarge
                    ? 'The upload exceeds PHP post_max_size. Increase post_max_size on the server and try again.'
                    : 'Select a file and try uploading it again.',
            ]);
        }
        if ($attachment['error'] !== UPLOAD_ERR_OK) {
            $respond([
                'ok' => false,
                'error' => in_array($attachment['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
                    ? 'The attachment exceeds the server upload limit.'
                    : 'The attachment could not be uploaded. Please try again.',
            ]);
        }
        if (!isset($attachment['tmp_name'], $attachment['size'], $attachment['name'])
            || !is_string($attachment['tmp_name'])
            || !is_string($attachment['name'])
            || !is_int($attachment['size'])
            || !is_uploaded_file($attachment['tmp_name'])
            || $attachment['size'] <= 0
        ) {
            $respond(['ok' => false, 'error' => 'The uploaded file is invalid or empty.']);
        }
        if (!in_array($type, ['photo', 'video', 'document'], true)) {
            $respond(['ok' => false, 'error' => 'Select Photo, Video, or Document as the attachment type.']);
        }
        if (!is_int($uploadChatId) || $uploadChatId === 0) {
            $respond(['ok' => false, 'error' => 'Enter a valid non-zero Telegram Chat ID (Test / Upload Chat ID).']);
        }
        if (!in_array($parseMode, ['HTML', 'Markdown', ''], true)) {
            $parseMode = 'HTML';
        }

        $mimeType = (new finfo(FILEINFO_MIME_TYPE))->file($attachment['tmp_name']);
        $maxSize  = $type === 'photo' ? 10 * 1024 * 1024 : 50 * 1024 * 1024;
        if ($attachment['size'] > $maxSize) {
            $respond([
                'ok' => false,
                'error' => $type === 'photo'
                    ? 'Photos must be 10 MB or smaller.'
                    : 'Videos and documents must be 50 MB or smaller.',
            ]);
        }
        if ($type === 'photo' && !in_array($mimeType, ['image/jpeg', 'image/png'], true)) {
            $respond(['ok' => false, 'error' => 'Choose a JPEG or PNG image, or send this file as a document.']);
        }
        if ($type === 'video' && $mimeType !== 'video/mp4') {
            $respond(['ok' => false, 'error' => 'Choose an MP4 video, or send this file as a document.']);
        }

        $upload = tg_send_media_upload($token, $uploadChatId, $attachment['tmp_name'], $type, $caption, $parseMode, $attachment['name']);
        if (empty($upload['ok'])) {
            $respond(['ok' => false, 'error' => $upload['description'] ?? 'Telegram rejected the attachment upload.']);
        }

        $sentMessage = $upload['result'] ?? [];
        if ($type === 'photo') {
            $photoSizes   = $sentMessage['photo'] ?? [];
            $largestPhoto = end($photoSizes);
            $fileId       = $largestPhoto['file_id'] ?? null;
        } else {
            $fileId = $sentMessage[$type]['file_id'] ?? null;
        }
        if (!$fileId) {
            $respond(['ok' => false, 'error' => 'Telegram uploaded the file but returned no reusable file ID.']);
        }

        // Remove the temporary upload message so the chat only gets the final broadcast
        $deleted = isset($sentMessage['message_id'])
            ? tg_delete_message($token, $uploadChatId, (int)$sentMessage['message_id'])
            : ['ok' => false];

        $respond([
            'ok'              => true,
            'file_id'         => $fileId,
            'type'            => $type,
            'cleanup_warning' => empty($deleted['ok']),
        ]);
    }

    // ---- Send one batch of recipients ----------------------------------------
    if ($ajaxAction === 'batch') {
        if (!$tgPdo) {
            $respond(['ok' => false, 'error' => 'Database connection is unavailable.']);
        }

        $text         = $postString('message');
        $parseMode    = $postString('parse_mode', 'HTML');
        $testOnly     = $postString('test_only') === '1';
        $testChatId   = filter_var($_POST['test_chat_id'] ?? null, FILTER_VALIDATE_INT);
        $target       = $postString('target', 'all');
        $targetChatId = filter_var($_POST['target_chat_id'] ?? null, FILTER_VALIDATE_INT);
        $offset       = max(0, (int)($_POST['offset'] ?? 0));
        $limit        = max(1, min(25, (int)($_POST['limit'] ?? 10)));
        $fileId       = $postString('file_id');
        $fileType     = $postString('file_type');

        if (!in_array($parseMode, ['HTML', 'Markdown', ''], true)) {
            $parseMode = 'HTML';
        }
        if ($text === '' && $fileId === '') {
            $respond(['ok' => false, 'error' => 'Enter a message or attach a file.']);
        }
        if ($fileId !== '' && !in_array($fileType, ['photo', 'video', 'document'], true)) {
            $respond(['ok' => false, 'error' => 'The uploaded attachment type is invalid.']);
        }
        if ($testOnly && (!is_int($testChatId) || $testChatId === 0)) {
            $respond(['ok' => false, 'error' => 'Enter a valid non-zero Telegram Chat ID to send a test.']);
        }
        if (!$testOnly && !in_array($target, ['all', 'one'], true)) {
            $respond(['ok' => false, 'error' => 'Select a valid recipient option.']);
        }
        if (!$testOnly && $target === 'one' && !$targetChatId) {
            $respond(['ok' => false, 'error' => 'Enter a valid recipient chat ID.']);
        }

        if ($testOnly) {
            $chatIds = $offset === 0 ? [$testChatId] : [];
            $total   = 1;
        } elseif ($target === 'one') {
            $chatIds = $offset === 0 ? [$targetChatId] : [];
            $total   = 1;
        } else {
            try {
                $total  = (int)$tgPdo->query('SELECT COUNT(*) FROM tg_users')->fetchColumn();
                $stmt   = $tgPdo->prepare('SELECT chat_id FROM tg_users ORDER BY id ASC LIMIT ' . (int)$limit . ' OFFSET ' . (int)$offset);
                $stmt->execute();
                $chatIds = array_column($stmt->fetchAll(), 'chat_id');
            } catch (PDOException $e) {
                $respond(['ok' => false, 'error' => 'Could not load broadcast recipients from the database.']);
            }
        }

        $responses = tg_broadcast_batch(
            $token,
            $chatIds,
            $text,
            $parseMode,
            $fileId !== '' ? $fileId : null,
            $fileId !== '' ? $fileType : null
        );

        $sent = 0;
        $failed = 0;
        $blocked = 0;
        $failedIds = [];
        foreach ($responses as $index => $response) {
            if (!empty($response['ok'])) {
                $sent++;
            } elseif (($response['error_code'] ?? 0) === 403) {
                $blocked++;
            } else {
                $failed++;
                $failedIds[] = $chatIds[$index] ?? '';
            }
        }

        $nextOffset = $offset + count($chatIds);
        $respond([
            'ok'         => true,
            'sent'       => $sent,
            'failed'     => $failed,
            'blocked'    => $blocked,
            'failed_ids' => $failedIds,
            'next'       => $nextOffset,
            'total'      => $total,
            'done'       => $testOnly || $target === 'one' || $nextOffset >= $total || $chatIds === [],
        ]);
    }

    $respond(['ok' => false, 'error' => 'Unknown broadcast action.']);
}

// ── Page data ──────────────────────────────────────────────────────────────────
if ($tgPdo) {
    try {
        $userCount = (int)$tgPdo->query('SELECT COUNT(*) FROM tg_users')->fetchColumn();
    } catch (PDOException $e) {
        $userCount = 0;
    }
}
$webhookInfo = ($token !== '' && strpos($token, 'your_') !== 0) ? tg_webhook_info($token) : [];

require_once __DIR__ . '/includes/header.php';
?>
<div class="mb-8">
    <h1 class="text-3xl font-bold text-gray-800"><i class="fa-solid fa-bullhorn mr-2 text-blue-600"></i>Broadcast Message</h1>
    <p class="text-gray-500 mt-1">Send a message and/or an attachment to all Telegram bot users.</p>
</div>

<div id="resultBox"></div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Compose -->
    <div class="admin-card p-6 lg:col-span-2">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-lg font-bold text-gray-800"><i class="fa-solid fa-paper-plane mr-2 text-blue-600"></i>Compose Broadcast</h2>
            <span class="admin-badge bg-gray-100 text-gray-600"><?php echo number_format($userCount); ?> users</span>
        </div>

        <form id="broadcastForm" onsubmit="return false" enctype="multipart/form-data" class="space-y-5">
            <?php echo tg_csrf_field(); ?>

            <div>
                <label for="message" class="admin-label">Message <span class="font-normal text-gray-400">(optional when an attachment is selected; otherwise used as caption)</span></label>
                <textarea name="message" id="message" class="admin-input" rows="6"
                          placeholder="Write the broadcast message here…&#10;&#10;HTML: &lt;b&gt;bold&lt;/b&gt; &lt;i&gt;italic&lt;/i&gt; &lt;code&gt;code&lt;/code&gt;"></textarea>
                <p class="text-xs text-gray-500 mt-1">Characters: <span id="charCount">0</span></p>
            </div>

            <div>
                <label class="admin-label">Attachment (optional)</label>
                <div class="attachment-types">
                    <button type="button" class="admin-btn admin-btn-soft admin-btn-sm attach-type-btn active" data-type="">None</button>
                    <button type="button" class="admin-btn admin-btn-soft admin-btn-sm attach-type-btn" data-type="photo">🖼 Photo</button>
                    <button type="button" class="admin-btn admin-btn-soft admin-btn-sm attach-type-btn" data-type="video">🎥 Video</button>
                    <button type="button" class="admin-btn admin-btn-soft admin-btn-sm attach-type-btn" data-type="document">📄 Document</button>
                </div>
                <div id="attachmentPicker" hidden>
                    <input type="file" name="attachment" id="attachment" class="admin-input bg-white">
                    <small id="attachmentHint" class="text-gray-500"></small>
                    <div id="attachmentPreview" class="attachment-preview" hidden></div>
                    <div id="uploadStatus" role="status" aria-live="polite" class="mt-2"></div>
                </div>
            </div>

            <div class="grid md:grid-cols-2 gap-5">
                <div>
                    <label for="parseMode" class="admin-label">Parse Mode</label>
                    <select name="parse_mode" id="parseMode" class="admin-input">
                        <option value="HTML">HTML</option>
                        <option value="Markdown">Markdown</option>
                        <option value="">Plain text</option>
                    </select>
                </div>
                <div>
                    <label for="target" class="admin-label">Recipients</label>
                    <select id="target" class="admin-input">
                        <option value="all">All users (<?php echo number_format($userCount); ?>)</option>
                        <option value="one">Specific user</option>
                    </select>
                </div>
            </div>

            <div id="targetChatWrap" hidden>
                <label for="targetChatId" class="admin-label">Recipient Chat ID</label>
                <input type="number" id="targetChatId" class="admin-input" placeholder="Telegram chat ID">
            </div>

            <div class="grid md:grid-cols-2 gap-5">
                <div>
                    <label for="batchSize" class="admin-label">Batch size</label>
                    <select id="batchSize" class="admin-input">
                        <option value="10">10 (safer)</option>
                        <option value="20" selected>20 (recommended)</option>
                        <option value="25">25</option>
                    </select>
                </div>
                <div>
                    <label for="testChatId" class="admin-label">Test / Upload Chat ID</label>
                    <input type="number" id="testChatId" class="admin-input" placeholder="User, group, or channel Chat ID">
                    <small class="text-gray-500">Required for "Send Test" and for attachment uploads. The user must have started the bot; for groups/channels the bot needs access.</small>
                </div>
            </div>

            <div class="flex flex-wrap gap-3">
                <button type="button" id="testButton" class="admin-btn admin-btn-soft"><i class="fa-solid fa-flask"></i>Send Test</button>
                <button type="button" id="sendButton" class="admin-btn admin-btn-primary"><i class="fa-solid fa-bullhorn"></i>Send Broadcast</button>
                <button type="button" id="stopButton" class="admin-btn admin-btn-danger" hidden><i class="fa-solid fa-stop"></i>Stop</button>
            </div>
        </form>

        <div id="progressWrap" class="broadcast-progress" hidden>
            <div class="progress-labels">
                <span id="progressLabel">Preparing…</span>
                <span id="progressStats"></span>
            </div>
            <div class="progress-track"><div id="progressBar" class="progress-fill"></div></div>
            <div class="progress-counts">
                Sent: <strong id="sentCount">0</strong>
                &nbsp;·&nbsp; Blocked: <strong id="blockedCount">0</strong>
                &nbsp;·&nbsp; Failed: <strong id="failedCount">0</strong>
            </div>
        </div>
    </div>

    <!-- Info panel -->
    <div class="space-y-6">
        <div class="admin-card p-6">
            <h2 class="text-lg font-bold text-gray-800 mb-4"><i class="fa-solid fa-circle-info mr-2 text-purple-600"></i>Bot Status</h2>
            <ul class="space-y-3 text-sm">
                <li class="flex items-center justify-between border-b border-gray-100 pb-3">
                    <span class="text-gray-600">Bot Token</span>
                    <?php if ($token !== '' && strpos($token, 'your_') !== 0): ?>
                        <span class="admin-badge bg-green-100 text-green-700">Configured</span>
                    <?php else: ?>
                        <span class="admin-badge bg-red-100 text-red-700">Missing</span>
                    <?php endif; ?>
                </li>
                <li class="flex items-center justify-between border-b border-gray-100 pb-3">
                    <span class="text-gray-600">Webhook</span>
                    <?php if (!empty($webhookInfo['ok']) && !empty($webhookInfo['result']['url'])): ?>
                        <span class="admin-badge bg-green-100 text-green-700">Active</span>
                    <?php else: ?>
                        <span class="admin-badge bg-yellow-100 text-yellow-700">Not set</span>
                    <?php endif; ?>
                </li>
                <li class="flex items-center justify-between">
                    <span class="text-gray-600">Bot Users</span>
                    <span class="font-bold text-gray-800"><?php echo number_format($userCount); ?></span>
                </li>
            </ul>
            <?php if (!empty($webhookInfo['ok']) && !empty($webhookInfo['result']['url'])): ?>
                <p class="text-xs text-gray-500 mt-3 break-all"><?php echo tg_e($webhookInfo['result']['url']); ?></p>
            <?php endif; ?>
        </div>

        <div class="admin-card p-6">
            <h2 class="text-lg font-bold text-gray-800 mb-2"><i class="fa-solid fa-lightbulb mr-2 text-yellow-500"></i>How it works</h2>
            <ul class="text-sm text-gray-600 space-y-2 list-disc pl-5">
                <li>Send a test to yourself before broadcasting.</li>
                <li>Attachments are uploaded to Telegram once, then reused by file ID across small recipient batches.</li>
                <li>The temporary upload message is deleted after Telegram returns the file ID.</li>
                <li>Any valid Telegram Chat ID can receive the test/broadcast, even if it is not in the bot database.</li>
                <li>You can stop between batches. Users who blocked the bot may not receive messages.</li>
            </ul>
        </div>

        <div class="admin-card p-6">
            <h2 class="text-lg font-bold text-gray-800 mb-2"><i class="fa-solid fa-paperclip mr-2 text-blue-600"></i>Attachment limits</h2>
            <div class="text-sm text-gray-600 space-y-1">
                <div>JPEG/PNG photo: up to 10 MB</div>
                <div>MP4 video: up to 50 MB</div>
                <div>Other files: up to 50 MB</div>
                <div class="text-gray-400">Your PHP upload limit may be lower.</div>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    const CSRF = <?php echo json_encode(tg_csrf_token()); ?>;
    const USER_COUNT = <?php echo (int)$userCount; ?>;
    const $ = id => document.getElementById(id);
    const message = $('message');
    const attachmentInput = $('attachment');
    const attachmentPicker = $('attachmentPicker');
    const attachmentPreview = $('attachmentPreview');
    const attachmentHint = $('attachmentHint');
    const uploadStatus = $('uploadStatus');
    const testChatId = $('testChatId');
    const target = $('target');
    const targetChatWrap = $('targetChatWrap');
    const resultBox = $('resultBox');
    const progressWrap = $('progressWrap');
    const progressBar = $('progressBar');
    const progressLabel = $('progressLabel');
    const progressStats = $('progressStats');
    const sentCount = $('sentCount');
    const blockedCount = $('blockedCount');
    const failedCount = $('failedCount');
    const typeButtons = Array.from(document.querySelectorAll('.attach-type-btn'));

    let attachmentType = '';
    let uploadedFileId = null;
    let uploadedFileType = null;
    let previewUrl = null;
    let stopRequested = false;
    let totals = { sent: 0, blocked: 0, failed: 0 };

    const hints = {
        photo: 'JPEG or PNG image — up to 10 MB',
        video: 'MP4 video — up to 50 MB',
        document: 'Any file type — up to 50 MB'
    };
    const accepts = {
        photo: 'image/jpeg,image/png',
        video: 'video/mp4',
        document: '*/*'
    };

    function setUploadStatus(text, type = '') {
        uploadStatus.textContent = text;
        uploadStatus.className = type ? 'admin-alert admin-alert-' + (type === 'success' ? 'success' : 'error') : 'mt-2';
        uploadStatus.hidden = text === '';
    }

    function clearPreview() {
        if (previewUrl) URL.revokeObjectURL(previewUrl);
        previewUrl = null;
        attachmentPreview.replaceChildren();
        attachmentPreview.hidden = true;
    }

    function resetAttachment() {
        uploadedFileId = null;
        uploadedFileType = null;
        attachmentInput.value = '';
        clearPreview();
        setUploadStatus('');
    }

    typeButtons.forEach(button => button.addEventListener('click', () => {
        attachmentType = button.dataset.type;
        typeButtons.forEach(item => item.classList.toggle('active', item === button));
        // Active button styling
        typeButtons.forEach(item => {
            item.classList.toggle('admin-btn-primary', item === button);
            item.classList.toggle('admin-btn-soft', item !== button);
        });
        resetAttachment();
        attachmentPicker.hidden = attachmentType === '';
        if (attachmentType) {
            attachmentInput.accept = accepts[attachmentType];
            attachmentHint.textContent = hints[attachmentType];
        }
    }));

    attachmentInput.addEventListener('change', () => {
        uploadedFileId = null;
        uploadedFileType = null;
        setUploadStatus('');
        clearPreview();
        const file = attachmentInput.files[0];
        if (!file) return;

        const maxSize = attachmentType === 'photo' ? 10 * 1024 * 1024 : 50 * 1024 * 1024;
        if (file.size > maxSize) {
            attachmentInput.value = '';
            setUploadStatus(attachmentType === 'photo' ? 'Photo must be 10 MB or smaller.' : 'File must be 50 MB or smaller.', 'danger');
            return;
        }

        attachmentPreview.hidden = false;
        if (attachmentType === 'photo') {
            previewUrl = URL.createObjectURL(file);
            const image = document.createElement('img');
            image.src = previewUrl;
            image.alt = 'Attachment preview';
            attachmentPreview.append(image);
        } else if (attachmentType === 'video') {
            previewUrl = URL.createObjectURL(file);
            const video = document.createElement('video');
            video.src = previewUrl;
            video.controls = true;
            video.preload = 'metadata';
            attachmentPreview.append(video);
        } else {
            const name = document.createElement('strong');
            name.textContent = file.name;
            const size = document.createElement('small');
            size.textContent = (file.size / (1024 * 1024)).toFixed(2) + ' MB';
            attachmentPreview.append(name, document.createElement('br'), size);
        }
    });

    target.addEventListener('change', () => {
        targetChatWrap.hidden = target.value !== 'one';
    });
    message.addEventListener('input', () => {
        $('charCount').textContent = message.value.length;
    });

    function showAlert(text, type = 'info') {
        const cls = type === 'success'
            ? 'admin-alert-success'
            : (type === 'danger' ? 'admin-alert-error' : 'admin-alert-info');
        resultBox.innerHTML = '<div class="admin-alert ' + cls + '">' + text.replace(/[<>&]/g, c => ({'<':'&lt;','>':'&gt;','&':'&amp;'}[c])) + '</div>';
    }

    function setBusy(busy) {
        $('sendButton').disabled = busy;
        $('testButton').disabled = busy;
        message.disabled = busy;
        target.disabled = busy;
        $('parseMode').disabled = busy;
        $('batchSize').disabled = busy;
        testChatId.disabled = busy;
        $('targetChatId').disabled = busy;
        attachmentInput.disabled = busy;
        typeButtons.forEach(button => button.disabled = busy);
        $('stopButton').hidden = !busy;
    }

    function isValidChatId(value) {
        const normalized = value.trim();
        const numericId = Number(normalized);
        return /^-?\d+$/.test(normalized) && Number.isSafeInteger(numericId) && numericId !== 0;
    }

    async function uploadAttachment(file) {
        const fd = new FormData();
        fd.append('csrf_token', CSRF);
        fd.append('attachment', file);
        fd.append('attach_type', attachmentType);
        fd.append('message', message.value.trim());
        fd.append('parse_mode', $('parseMode').value);
        fd.append('test_chat_id', testChatId.value.trim());
        setUploadStatus('Uploading attachment to Telegram…', 'info');

        const response = await fetch('?ajax=upload', { method: 'POST', body: fd, credentials: 'same-origin' });
        const data = await response.json();
        if (!response.ok || !data.ok) {
            throw new Error(data.error || 'Attachment upload failed.');
        }
        uploadedFileId = data.file_id;
        uploadedFileType = data.type;
        setUploadStatus(
            data.cleanup_warning
                ? 'File uploaded; Telegram could not delete the temporary upload message.'
                : 'Attachment uploaded once and ready for the broadcast.',
            data.cleanup_warning ? 'warning' : 'success'
        );
    }

    async function sendBatch(payload) {
        const body = new FormData();
        body.append('csrf_token', CSRF);
        Object.entries(payload).forEach(([key, value]) => body.append(key, value));
        const response = await fetch('?ajax=batch', { method: 'POST', body, credentials: 'same-origin' });
        const data = await response.json();
        if (!response.ok || !data.ok) {
            throw new Error(data.error || 'Broadcast batch failed.');
        }
        return data;
    }

    $('testButton').addEventListener('click', () => runBroadcast(true));
    $('sendButton').addEventListener('click', () => runBroadcast(false));
    $('stopButton').addEventListener('click', () => { stopRequested = true; });

    async function runBroadcast(testOnly) {
        const text = message.value.trim();
        const file = attachmentInput.files[0] || null;
        const hasFile = Boolean(file && attachmentType);
        if (!text && !hasFile) {
            showAlert('Enter a message or choose an attachment first.', 'warning');
            return;
        }
        if ((testOnly || hasFile) && !isValidChatId(testChatId.value)) {
            showAlert('Enter a valid Telegram Chat ID. The ID need not be in the bot database, but Telegram requires the user to start the bot first; groups/channels must be accessible to the bot.', 'warning');
            return;
        }
        if (!testOnly && target.value === 'one' && !$('targetChatId').value.trim()) {
            showAlert('Enter the recipient Chat ID.', 'warning');
            return;
        }

        const recipientCount = target.value === 'one' ? 1 : USER_COUNT;
        if (!testOnly && recipientCount === 0) {
            showAlert('There are no recipients available for this broadcast.', 'warning');
            return;
        }
        if (!testOnly && !window.confirm(
            'Send this ' + (hasFile ? 'message with attachment' : 'message') + ' to ' +
            recipientCount + ' selected user(s)? This cannot be undone.'
        )) return;

        stopRequested = false;
        totals = { sent: 0, blocked: 0, failed: 0 };
        sentCount.textContent = '0';
        blockedCount.textContent = '0';
        failedCount.textContent = '0';
        progressBar.style.width = '0%';
        progressBar.textContent = '';
        progressLabel.textContent = 'Preparing…';
        progressStats.textContent = '';
        progressWrap.hidden = false;
        resultBox.replaceChildren();
        setBusy(true);

        try {
            if (hasFile && !uploadedFileId) {
                await uploadAttachment(file);
            }

            let offset = 0;
            let total = testOnly ? 1 : recipientCount;
            const batchSize = Number($('batchSize').value);

            while (true) {
                if (stopRequested) {
                    showAlert('Stopped. ' + totals.sent + ' message(s) sent before stopping.', 'warning');
                    break;
                }

                progressLabel.textContent = 'Sending…';
                const data = await sendBatch({
                    message: text,
                    parse_mode: $('parseMode').value,
                    test_only: testOnly ? 1 : 0,
                    test_chat_id: testChatId.value.trim(),
                    target: target.value,
                    target_chat_id: $('targetChatId').value.trim(),
                    offset,
                    limit: batchSize,
                    file_id: uploadedFileId || '',
                    file_type: uploadedFileType || ''
                });

                totals.sent += data.sent;
                totals.blocked += data.blocked;
                totals.failed += data.failed;
                sentCount.textContent = String(totals.sent);
                blockedCount.textContent = String(totals.blocked);
                failedCount.textContent = String(totals.failed);
                total = data.total || total;
                const percent = total ? Math.min(100, Math.round(data.next * 100 / total)) : 100;
                progressBar.style.width = percent + '%';
                progressBar.textContent = percent + '%';
                progressLabel.textContent = 'Processed ' + data.next + ' of ' + total;
                progressStats.textContent = 'Batch size: ' + batchSize;

                if (data.done) {
                    progressLabel.textContent = testOnly ? 'Test complete.' : 'Broadcast complete.';
                    showAlert(
                        (testOnly ? 'Test' : 'Broadcast') + ' complete — sent: ' + totals.sent +
                        ', blocked: ' + totals.blocked + ', failed: ' + totals.failed + '.',
                        totals.failed ? 'info' : 'success'
                    );
                    break;
                }

                offset = data.next;
                await new Promise(resolve => setTimeout(resolve, 1000));
            }
        } catch (error) {
            showAlert(error.message, 'danger');
            progressLabel.textContent = 'Stopped due to an error.';
        } finally {
            setBusy(false);
        }
    }
})();
</script>

<style>
    .attachment-types { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 10px; }
    .attachment-types .admin-btn.active { box-shadow: 0 0 0 2px #1877F2 inset; }
    .admin-alert-info { background: #e0f2fe; color: #075985; border: 1px solid #7dd3fc; }
    .attachment-preview { margin-top: 10px; padding: 12px; border: 1px dashed #cbd5e1; border-radius: 10px; text-align: center; overflow: hidden; }
    .attachment-preview img, .attachment-preview video { max-width: 100%; max-height: 220px; border-radius: 8px; }
    .broadcast-progress { margin-top: 24px; padding-top: 18px; border-top: 1px solid #e5e7eb; }
    .progress-labels { display: flex; justify-content: space-between; gap: 10px; margin-bottom: 8px; font-size: 13px; color: #374151; }
    .progress-track { height: 16px; background: #e5e7eb; border-radius: 10px; overflow: hidden; }
    .progress-fill { height: 100%; width: 0; background: #16a34a; color: #fff; text-align: center; font-size: 11px; transition: width .25s; }
    .progress-counts { margin-top: 8px; font-size: 13px; color: #6b7280; }
</style>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
