<?php
/**
 * @File Name: Telegram Bot - Webhook Handler
 * @project: FB2Mate - Facebook Video Downloader
 * @author: Saieed Rahman
 * @copyright: SidMan Labs 2027
 * @description: Standalone Telegram webhook — receives bot updates, extracts Facebook AND Instagram video links with its own extractors, and replies with SD/HD download buttons. Supports /start, /fb, /insta, /help, /about, /donate (Telegram Stars + PayPal) and /cancel. Independent from the website and its API.
 */
// fb2mate/tg/bot.php - Telegram Bot for Facebook Video Downloader

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/extractor.php';
require_once __DIR__ . '/includes/instagram.php';
require_once __DIR__ . '/includes/telegram.php';

$bot_token = TG_BOT_TOKEN;
$api_url   = "https://api.telegram.org/bot{$bot_token}/";
$cache_dir = TG_CACHE_DIR;

// Payment / developer details (shown in /donate and /about)
define('TG_PAYPAL_URL', 'https://www.paypal.com/donate/?hosted_button_id=L9RXDHKWYJRWQ');
define('TG_DEV_NAME',   'Saieed Rahman');
define('TG_DEV_ADDRESS', 'Beanibazar, Sylhet');
define('TG_DEV_CONTACT', '+974-66489944');

// Ensure cache directory exists
if (!file_exists($cache_dir)) {
    mkdir($cache_dir, 0755, true);
}

// ── Bot's own database (optional — bot still works if DB is unavailable) ─────
$botDb = tg_pdo();
if ($botDb) {
    tg_ensure_schema($botDb);
}

// Receive incoming update
$rawInput = file_get_contents('php://input');
$update   = json_decode($rawInput, true);
if (!$update) {
    exit;
}

// Always log incoming updates for the admin panel → Bot Logs
if ($rawInput !== '') {
    tg_log_line('updates.log', $rawInput);
}

// Process the update (messages, callbacks, payments)
if (isset($update['message'])) {
    processMessage($update['message']);
} elseif (isset($update['callback_query'])) {
    processCallback($update['callback_query']);
} elseif (isset($update['pre_checkout_query'])) {
    processPreCheckout($update['pre_checkout_query']);
} elseif (isset($update['my_chat_member'])) {
    // The user just (re)started/blocked the bot — refresh the command menu for them
    $cmChat = $update['my_chat_member']['chat']['id'] ?? null;
    if ($cmChat) {
        tg_setup_bot_menu($bot_token);
    }
}

// ── Register the slash-command menu (hamburger toggle) once per day ──────────
// Done after the reply so it never delays the user-facing response.
$menuFlag = $cache_dir . 'commands_registered.flag';
if (!file_exists($menuFlag) || (time() - filemtime($menuFlag)) > 86400) {
    tg_setup_bot_menu($bot_token);
    @touch($menuFlag);
}

// Always refresh the hamburger menu button so the command list stays attached
// to the input bar (Telegram remembers per-chat, so this is cheap).
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    tg_set_menu_button($bot_token);
}

/**
 * Normalises the incoming text: trims it and removes any @BotUsername suffix from commands.
 */
function cleanInput(string $text): string
{
    $text = trim($text);
    // "/start@MyBot" or "/fb@MyBot <link>" → "/start" / "/fb <link>"
    $text = preg_replace('/^(\/[a-z0-9_]+)@\S+/i', '$1', $text);
    return $text;
}

function processMessage($message)
{
    global $api_url, $cache_dir, $botDb;
    $chat_id = $message['chat']['id'];
    $rawText = $message['text'] ?? '';
    $text    = cleanInput($rawText);
    $user_id = $message['from']['id'];
    $from    = $message['from'] ?? [];

    // Track the Telegram user
    if ($botDb) {
        tg_log_user($botDb, $from);
    }

    // Successful Telegram Stars donation (Telegram sends a message with successful_payment)
    if (!empty($message['successful_payment'])) {
        processSuccessfulPayment($message);
        return;
    }

    // Lower-case text for the word buttons on the reply keyboard
    $normalized = function_exists('mb_strtolower') ? mb_strtolower($text) : strtolower($text);
    $cmd        = strtolower(preg_split('/\s+/', $text)[0] ?? '');

    // ---------- /start --------------------------------------------------------
    if ($cmd === '/start') {
        if ($botDb) {
            tg_log_command($botDb, $chat_id, '/start');
        }
        sendMessage(
            $chat_id,
            "👋 Welcome to <b>FB2Mate Bot</b>!\n\n"
            . "Download public <b>Facebook</b> and <b>Instagram</b> videos in SD/HD quality.\n\n"
            . "• Just paste a video link, or\n"
            . "• Use /fb for Facebook, /insta for Instagram\n\n"
            . "Tap the menu button next to the input to see all commands.",
            replyKeyboard(),
            'HTML'
        );
        return;
    }

    // ---------- /help (also the ❓ Help button) --------------------------------
    if ($cmd === '/help' || $normalized === 'help' || $normalized === '❓ help') {
        if ($botDb) {
            tg_log_command($botDb, $chat_id, '/help');
        }
        sendMessage($chat_id, helpText(), replyKeyboard(), 'HTML');
        return;
    }

    // ---------- /about (also the ℹ️ About button) -------------------------------
    if ($cmd === '/about' || $normalized === 'about' || $normalized === 'ℹ️ about' || $normalized === '🌐 supported sites' || $normalized === 'supported sites') {
        if ($botDb) {
            tg_log_command($botDb, $chat_id, '/about');
        }
        sendMessage($chat_id, aboutText(), replyKeyboard(), 'HTML');
        return;
    }

    // ---------- 📥 How to Use button -------------------------------------------
    if ($normalized === 'how to use' || $normalized === '📥 how to use') {
        sendMessage($chat_id, howToUseText(), replyKeyboard(), 'HTML');
        return;
    }

    // ---------- WebApp-style button labels -----------------------------------
    // "📘 Facebook" / "📸 Instagram" buttons show the same prompt as /fb /insta
    if ($normalized === '📘 facebook' || $normalized === 'facebook') {
        if ($botDb) {
            tg_log_command($botDb, $chat_id, '/fb');
        }
        sendMessage($chat_id, "📘 <b>Facebook Downloader</b>\n\nSend a public Facebook video link — or use:\n<code>/fb https://www.facebook.com/watch/?v=123456789</code>", replyKeyboard(), 'HTML');
        return;
    }
    if ($normalized === '📸 instagram' || $normalized === 'instagram') {
        if ($botDb) {
            tg_log_command($botDb, $chat_id, '/insta');
        }
        sendMessage($chat_id, "📸 <b>Instagram Downloader</b>\n\nSend a public Instagram post / Reel / IGTV link — or use:\n<code>/insta https://www.instagram.com/reel/ABC123/</code>", replyKeyboard(), 'HTML');
        return;
    }
    if ($normalized === '❤️ donate' || $normalized === 'donate') {
        if ($botDb) {
            tg_log_command($botDb, $chat_id, '/donate');
        }
        sendDonate($chat_id);
        return;
    }

    // ---------- /fb -------------------------------------------------------------
    if ($cmd === '/fb') {
        if ($botDb) {
            tg_log_command($botDb, $chat_id, '/fb');
        }
        $arg = trim(substr($text, 3));
        if (preg_match('/(https?:\/\/\S+)/i', $arg, $m)) {
            handleVideoLink($chat_id, $user_id, rtrim($m[1], '.,;:!?)'), 'facebook');
        } elseif ($arg !== '') {
            sendMessage($chat_id, "📘 <b>Facebook Downloader</b>\n\nPlease send a full Facebook link after /fb:\n<code>/fb https://www.facebook.com/watch/?v=123456789</code>", replyKeyboard(), 'HTML');
        } else {
            sendMessage($chat_id, "📘 <b>Facebook Downloader</b>\n\nSend a public Facebook video link right after the command:\n<code>/fb https://www.facebook.com/watch/?v=123456789</code>\n\nOr simply paste the link in the chat.", replyKeyboard(), 'HTML');
        }
        return;
    }

    // ---------- /insta ------------------------------------------------------------
    if ($cmd === '/insta') {
        if ($botDb) {
            tg_log_command($botDb, $chat_id, '/insta');
        }
        $arg = trim(substr($text, 6));
        if (preg_match('/(https?:\/\/\S+)/i', $arg, $m)) {
            handleVideoLink($chat_id, $user_id, rtrim($m[1], '.,;:!?)'), 'instagram');
        } elseif ($arg !== '') {
            sendMessage($chat_id, "📸 <b>Instagram Downloader</b>\n\nPlease send a full Instagram link after /insta:\n<code>/insta https://www.instagram.com/reel/ABC123/</code>", replyKeyboard(), 'HTML');
        } else {
            sendMessage($chat_id, "📸 <b>Instagram Downloader</b>\n\nSend a public Instagram post / Reel / IGTV link right after the command:\n<code>/insta https://www.instagram.com/reel/ABC123/</code>\n\nOr simply paste the link in the chat.", replyKeyboard(), 'HTML');
        }
        return;
    }
    // ---------- /cancel -----------------------------------------------------------
    if ($cmd === '/cancel') {
        if ($botDb) {
            tg_log_command($botDb, $chat_id, '/cancel');
        }
        $cacheFile = $cache_dir . $user_id . '.json';
        if (file_exists($cacheFile)) {
            @unlink($cacheFile);
            sendMessage($chat_id, "✖️ <b>Download cancelled.</b>\n\nThe pending video was removed. Send a new link any time.", replyKeyboard(), 'HTML');
        } else {
            sendMessage($chat_id, "ℹ️ There is no active download to cancel.", replyKeyboard(), 'HTML');
        }
        return;
    }

    // ---------- /donate -------------------------------------------------------------
    if ($cmd === '/donate' || $normalized === 'donate' || $normalized === '❤️ donate') {
        if ($botDb) {
            tg_log_command($botDb, $chat_id, '/donate');
        }
        sendDonate($chat_id);
        return;
    }

    // ---------- Any link in the message: auto-detect the platform -------------------
    if (preg_match('/(https?:\/\/\S+)/i', $text, $m)) {
        $link = rtrim($m[1], '.,;:!?)');
        if (preg_match('/facebook\.com|fb\.watch/i', $link)) {
            handleVideoLink($chat_id, $user_id, $link, 'facebook');
            return;
        }
        if (preg_match('/instagram\.com|instagr\.am/i', $link)) {
            handleVideoLink($chat_id, $user_id, $link, 'instagram');
            return;
        }
    }

    sendMessage(
        $chat_id,
        "❓ Please send a valid <b>Facebook</b> or <b>Instagram</b> video link.\nExamples:\n"
        . "• https://www.facebook.com/watch/?v=123456789\n"
        . "• https://www.instagram.com/reel/ABC123/\n\n"
        . "Type /help to see all commands.",
        null,
        'HTML'
    );
}

/**
 * Extracts a video from a Facebook/Instagram link, caches the result and shows
 * the HD/SD inline keyboard.
 *
 * @param string $platform 'facebook' | 'instagram' (explicit via /fb or /insta, or auto-detected)
 */
function handleVideoLink($chat_id, $user_id, string $link, string $platform)
{
    global $cache_dir, $botDb;

    // Log the pasted link for the admin panel
    if ($botDb) {
        tg_log_pasted_link($botDb, $chat_id, $link);
    }

    if ($platform === 'instagram') {
        if (!tg_is_valid_ig_url($link)) {
            sendMessage($chat_id, "❌ Please send a valid Instagram video link.");
            return;
        }
        $fallback = 'Instagram Video';
    } else {
        if (!tg_is_valid_fb_url($link)) {
            sendMessage($chat_id, "❌ Please send a valid Facebook video link.");
            return;
        }
        $platform = 'facebook';
        $fallback = 'Facebook Video';
    }

    sendMessage($chat_id, "⏳ Fetching video info... please wait.");

    // Extract video info directly (no website API needed)
    if ($platform === 'instagram') {
        $data = tg_extract_instagram_info($link);
    } else {
        $data = tg_extract_video_info($link);
        $data['platform'] = 'facebook';
    }

    if (empty($data['success'])) {
        $errorMsg = $data['error'] ?? "Video not found. Please check if the video is public.";
        tg_log_line('errors.log', '[BOT] ' . $errorMsg . ' | url=' . $link);
        if ($platform === 'instagram') {
            if (strpos($errorMsg, 'Could not reach Instagram.') === 0) {
                sendMessage($chat_id, "❌ Instagram could not be reached right now. Please try again later.");
            } else {
                sendMessage(
                    $chat_id,
                    "❌ Instagram did not provide downloadable video data for this link. The post may be private, restricted, or photo-only, or Instagram may be blocking access. Try a publicly accessible Reel or video post again later."
                );
            }
        } else {
            sendMessage($chat_id, "❌ Video not found. Please check if the video is public.");
        }
        return;
    }

    // Store video info in cache for this user (valid for 10 minutes)
    $cacheFile = $cache_dir . $user_id . '.json';
    file_put_contents($cacheFile, json_encode([
        'expires'  => time() + 600,
        'platform' => $platform,
        'title'    => $data['title'] ?? $fallback,
        'links'    => $data['links'],
        'thumb'    => $data['thumbnail'] ?? '',
        'url'      => $link,
    ]));

    $replyMarkup = qualityKeyboard($data['links']);

    $platformLabel = $platform === 'instagram' ? 'Instagram' : 'Facebook';
    $caption = "📹 <b>" . htmlspecialchars($data['title'] ?? $fallback) . "</b>\n\n"
        . "🌐 Platform: " . $platformLabel . "\nSelect quality:";
    sendMessage($chat_id, $caption, $replyMarkup, 'HTML');
}

function processCallback($callback)
{
    global $api_url, $cache_dir, $botDb;
    $callback_id = $callback['id'];
    $chat_id     = $callback['message']['chat']['id'];
    $user_id     = $callback['from']['id'];
    $data        = $callback['data'];

    // ── Donation buttons (Telegram Stars) ────────────────────────────────────
    if (strpos($data, 'donate_stars|') === 0) {
        $amount = (int)explode('|', $data)[1];
        if (!in_array($amount, [10, 50, 100], true)) {
            answerCallbackQuery($callback_id, "⚠️ Invalid amount.", true);
            return;
        }
        answerCallbackQuery($callback_id, "⭐ Opening {$amount}-Star donation...");
        $res = tg_send_invoice(
            $GLOBALS['bot_token'],
            $chat_id,
            "⭐ Donate {$amount} Stars",
            "Thank you for supporting the FB2Mate Bot! Your donation helps keep the bot running and improving.",
            "donate_stars_{$amount}",
            $amount,
            "Donation ({$amount} Stars)"
        );
        if (empty($res['ok'])) {
            sendMessage($chat_id, "❌ Could not open the Stars invoice. Please try again later.");
        }
        return;
    }

    // ── Quality selection ────────────────────────────────────────────────────
    $quality     = ($data === 'quality_hd') ? 'hd' : (($data === 'quality_sd') ? 'sd' : null);
    if ($quality === null) {
        answerCallbackQuery($callback_id, "Unknown action.");
        return;
    }

    // Load cache
    $cacheFile = $cache_dir . $user_id . '.json';
    if (!file_exists($cacheFile)) {
        answerCallbackQuery($callback_id, "⏰ Session expired. Please send the link again.", true);
        return;
    }
    $cache = json_decode(file_get_contents($cacheFile), true);
    if ($cache['expires'] < time()) {
        unlink($cacheFile);
        answerCallbackQuery($callback_id, "⏰ Session expired. Please send the link again.", true);
        return;
    }

    $downloadUrl = null;
    foreach ($cache['links'] as $link) {
        if ($link['quality'] === $quality) {
            $downloadUrl = $link['url'];
            break;
        }
    }

    if (!$downloadUrl) {
        answerCallbackQuery($callback_id, "This quality is not available.", true);
        return;
    }

    // Answer callback to hide loading
    answerCallbackQuery($callback_id, "✅ Download starting...");

    // Log the download for the admin panel's Downloads page
    if ($botDb) {
        tg_log_download($botDb, $chat_id, (string)($cache['url'] ?? ''), $downloadUrl, strtoupper($quality));
    }

    // Send "typing" action
    sendChatAction($chat_id, 'upload_video');

    // Download video from URL (max 50MB)
    $videoData = httpGet($downloadUrl, true);
    if (!$videoData) {
        sendMessage($chat_id, "❌ Failed to download the video. Please try again.");
        return;
    }

    // Prepare temp file
    $tempFile = tempnam(sys_get_temp_dir(), 'fb_vid_');
    file_put_contents($tempFile, $videoData);
    $fileSize = filesize($tempFile);
    if ($fileSize > 50 * 1024 * 1024) {
        unlink($tempFile);
        sendMessage($chat_id, "⚠️ This video is larger than 50MB — it cannot be sent via Telegram. Please try a smaller video.");
        return;
    }

    // Send video
    $caption   = "📥 <b>" . htmlspecialchars($cache['title']) . "</b>\n🎞 Quality: " . strtoupper($quality);
    $videoSent = sendVideo($chat_id, $tempFile, $caption);

    unlink($tempFile); // clean temp file
    if (!$videoSent) {
        sendMessage($chat_id, "❌ Failed to send the video. Please try again later.");
    }

    // Delete cache after send attempt
    unlink($cacheFile);
}

/**
 * Telegram requires every pre_checkout_query to be answered within 10 seconds.
 */
function processPreCheckout($query)
{
    $queryId = $query['id'] ?? '';
    $payload = (string)($query['invoice_payload'] ?? '');

    if ($queryId === '') {
        return;
    }

    // Only accept our own Stars donation invoices
    if (strpos($payload, 'donate_stars_') === 0) {
        tg_answer_pre_checkout($GLOBALS['bot_token'], $queryId, true);
    } else {
        tg_answer_pre_checkout($GLOBALS['bot_token'], $queryId, false, 'This invoice is not available anymore.');
    }
}

/**
 * Handles a successful Telegram Stars payment: thanks the user and logs it.
 */
function processSuccessfulPayment($message)
{
    $chat_id = $message['chat']['id'] ?? null;
    $payment = $message['successful_payment'] ?? [];
    if (!$chat_id || empty($payment)) {
        return;
    }
    $amount = (int)($payment['total_amount'] ?? 0);
    tg_log_line('updates.log', "[PAYMENT] chat={$chat_id} stars={$amount} payload=" . ($payment['invoice_payload'] ?? ''));
    sendMessage($chat_id, "🙏 <b>Thank you for your donation of {$amount} Stars!</b>\n\nYour support keeps FB2Mate Bot running. ❤️", null, 'HTML');
}

// ---------- Bot keyboard helper ----------
/**
 * Persistent reply keyboard (the button panel under the input bar).
 * Layout: 2 buttons on the top row, 1 button on the bottom row.
 * All other commands live in the hamburger ("/") menu next to the input.
 */
function replyKeyboard()
{
    return json_encode([
        'keyboard' => [
            [['text' => '📘 Facebook'], ['text' => '📸 Instagram']],
            [['text' => '📥 How to Use']],
        ],
        'resize_keyboard' => true,
        'is_persistent'   => true,
    ], JSON_UNESCAPED_UNICODE);
}

// ---------- Inline keyboard for download quality ----------
function qualityKeyboard(array $links)
{
    $row = [];
    foreach ($links as $l) {
        if (($l['quality'] ?? '') === 'hd') {
            $row[] = ['text' => '🎬 HD (High Quality)', 'callback_data' => 'quality_hd'];
        } elseif (($l['quality'] ?? '') === 'sd') {
            $row[] = ['text' => '📱 SD (Standard)', 'callback_data' => 'quality_sd'];
        }
    }
    return json_encode(['inline_keyboard' => [$row]], JSON_UNESCAPED_UNICODE);
}

// ---------- Bot texts ----------
function howToUseText(): string
{
    return "📥 <b>How to Use</b>\n\n"
        . "1. Copy a public Facebook or Instagram video link\n"
        . "2. Paste it here — or use /fb / /insta\n"
        . "3. Choose HD or SD quality\n"
        . "4. The video is sent to you in this chat\n\n"
        . "Use /cancel to cancel a pending download.";
}

function helpText(): string
{
    return "📖 <b>All Commands</b>\n\n"
        . "/start — Start the bot\n"
        . "/fb — Download a Facebook video\n"
        . "/insta — Download an Instagram video\n"
        . "/about — About the bot & developer\n"
        . "/help — This command list\n"
        . "/donate — Support the developer (Stars / PayPal)\n"
        . "/cancel — Cancel the current download\n\n"
        . "<b>How to download</b>\n"
        . "• Paste any public Facebook or Instagram link, or\n"
        . "• Send <code>/fb &lt;link&gt;</code> or <code>/insta &lt;link&gt;</code>\n"
        . "• Then tap HD or SD.";
}

function aboutText(): string
{
    return "ℹ️ <b>About FB2Mate Bot</b>\n\n"
        . "Facebook & Instagram video downloader bot.\n\n"
        . "🌐 <b>Supported</b>\n"
        . "• Facebook — videos, Reels, Stories, fb.watch\n"
        . "• Instagram — posts, Reels, IGTV, instagr.am\n\n"
        . "👨‍💻 <b>Developer</b>\n"
        . "👤 Name: " . TG_DEV_NAME . "\n"
        . "📍 Address: " . TG_DEV_ADDRESS . "\n"
        . "📞 Contact: " . TG_DEV_CONTACT . "\n\n"
        . "Type /help for all commands.";
}

function sendDonate($chatId)
{
    $keyboard = json_encode([
        'inline_keyboard' => [[
            ['text' => '⭐ 10 Stars',  'callback_data' => 'donate_stars|10'],
            ['text' => '⭐ 50 Stars',  'callback_data' => 'donate_stars|50'],
            ['text' => '⭐ 100 Stars', 'callback_data' => 'donate_stars|100'],
        ], [
            ['text' => '💳 Donate with PayPal', 'url' => TG_PAYPAL_URL],
        ]],
    ], JSON_UNESCAPED_UNICODE);

    sendMessage(
        $chatId,
        "❤️ <b>Support the Developer</b>\n\n"
        . "If you enjoy using this bot, your support means a lot and helps keep it running and improving!\n\n"
        . "<b>⭐ Telegram Stars</b>\nChoose an amount below to donate Stars directly in Telegram.\n\n"
        . "<b>💳 PayPal</b>\nUse the PayPal button below to donate any amount.\n\n"
        . "Thank you for your generosity! 🙏",
        $keyboard,
        'HTML'
    );
}

// ---------- Helper functions for Telegram API ----------
function sendMessage($chat_id, $text, $replyMarkup = null, $parseMode = null)
{
    global $api_url;
    $params = [
        'chat_id'    => $chat_id,
        'text'       => $text,
        'parse_mode' => $parseMode,
    ];
    if ($replyMarkup) {
        $params['reply_markup'] = $replyMarkup;
    }
    if ($parseMode === 'HTML') {
        $params['disable_web_page_preview'] = true;
    }
    httpPost($api_url . 'sendMessage', $params);
}

function sendVideo($chat_id, $filePath, $caption = '')
{
    global $api_url;
    $postFields = [
        'chat_id'    => $chat_id,
        'video'      => new CURLFile($filePath),
        'caption'    => $caption,
        'parse_mode' => 'HTML',
    ];
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $api_url . 'sendVideo');
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $postFields);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return ($httpCode == 200);
}

function answerCallbackQuery($callback_id, $text, $showAlert = false)
{
    global $api_url;
    $params = [
        'callback_query_id' => $callback_id,
        'text'              => $text,
        'show_alert'        => $showAlert,
    ];
    httpPost($api_url . 'answerCallbackQuery', $params);
}

function sendChatAction($chat_id, $action)
{
    global $api_url;
    $params = ['chat_id' => $chat_id, 'action' => $action];
    httpPost($api_url . 'sendChatAction', $params);
}

function httpPost($url, $params)
{
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $params);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    $result = curl_exec($ch);
    curl_close($ch);
    return $result;
}

function httpGet($url, $returnBinary = false)
{
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    $data = curl_exec($ch);
    curl_close($ch);
    return $data;
}
