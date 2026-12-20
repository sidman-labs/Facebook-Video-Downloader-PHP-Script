<?php
/**
 * @File Name: Telegram API - Bot API Client
 * @project: FB2Mate - Facebook Video Downloader
 * @author: Saieed Rahman
 * @copyright: SidMan Labs 2027
 * @description: Small cURL wrapper around the Telegram Bot API (sendMessage, sendVideo, invoices, setMyCommands, setChatMenuButton, answerPreCheckoutQuery, getWebhookInfo) used by the bot webhook handler, its command menu and the admin tools.
 */

if (!function_exists('tg_api_call')) {
    /**
     * Calls any Telegram Bot API method with form/multipart fields and returns the decoded JSON response.
     */
    function tg_api_call(string $token, string $method, array $params = [], int $timeout = 30): array
    {
        $url = 'https://api.telegram.org/bot' . $token . '/' . $method;

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $params,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_TIMEOUT        => $timeout,
        ]);

        $raw = curl_exec($ch);
        $err = curl_error($ch);
        curl_close($ch);

        if ($raw === false || $raw === '') {
            return ['ok' => false, 'description' => $err ?: 'No response from Telegram API'];
        }

        $json = json_decode($raw, true);
        return is_array($json) ? $json : ['ok' => false, 'description' => 'Invalid JSON from Telegram API'];
    }

    /**
     * Calls any Telegram Bot API method with a JSON body (best for nested arrays and real booleans).
     */
    function tg_json_call(string $token, string $method, array $params = [], int $timeout = 30): array
    {
        $url = 'https://api.telegram.org/bot' . $token . '/' . $method;

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode($params, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_TIMEOUT        => $timeout,
        ]);

        $raw = curl_exec($ch);
        $err = curl_error($ch);
        curl_close($ch);

        if ($raw === false || $raw === '') {
            return ['ok' => false, 'description' => $err ?: 'No response from Telegram API'];
        }

        $json = json_decode($raw, true);
        return is_array($json) ? $json : ['ok' => false, 'description' => 'Invalid JSON from Telegram API'];
    }

    /** Sends a text message, optionally with a keyboard (JSON string) and parse mode. */
    function tg_send_message(string $token, $chatId, string $text, ?string $replyMarkup = null, ?string $parseMode = 'HTML'): array
    {
        $params = [
            'chat_id' => $chatId,
            'text'    => $text,
        ];
        if ($parseMode !== null && $parseMode !== '') {
            $params['parse_mode'] = $parseMode;
        }
        if ($replyMarkup) {
            $params['reply_markup'] = $replyMarkup;
        }
        return tg_api_call($token, 'sendMessage', $params);
    }

    /** Returns current webhook status for the bot. */
    function tg_webhook_info(string $token): array
    {
        return tg_api_call($token, 'getWebhookInfo', [], 15);
    }

    /**
     * The bot's slash-command list (shown in the "/" menu and the input-bar menu button).
     */
    function tg_bot_command_list(): array
    {
        return [
            ['command' => 'start',  'description' => '🚀 Start the bot'],
            ['command' => 'fb',     'description' => '📘 Download a Facebook video'],
            ['command' => 'insta',  'description' => '📸 Download an Instagram video'],
            ['command' => 'help',   'description' => '📖 All commands & how to use'],
            ['command' => 'about',  'description' => 'ℹ️ About the bot & developer'],
            ['command' => 'donate', 'description' => '❤️ Support the developer'],
            ['command' => 'cancel', 'description' => '✖️ Cancel the current download'],
        ];
    }

    /**
     * Registers the bot's slash commands and sets the menu button next to the
     * message input so users get a "Menu" / "/" toggle with quick commands.
     */
    function tg_setup_bot_menu(string $token): array
    {
        $r1 = tg_json_call($token, 'setMyCommands', ['commands' => tg_bot_command_list()], 15);
        $r2 = tg_set_menu_button($token);

        if (!empty($r1['ok']) && !empty($r2['ok'])) {
            return ['ok' => true];
        }
        return ['ok' => false, 'description' => $r1['description'] ?? $r2['description'] ?? 'unknown error'];
    }

    /**
     * Sets the hamburger (menu) button next to the message input to show the command list.
     */
    function tg_set_menu_button(string $token): array
    {
        return tg_json_call($token, 'setChatMenuButton', ['menu_button' => ['type' => 'commands']], 15);
    }

    /**
     * Sends a Telegram Stars invoice (XTR currency) for donations.
     */
    function tg_send_invoice(string $token, $chatId, string $title, string $description, string $payload, int $stars, string $label = 'Donation'): array
    {
        return tg_json_call($token, 'sendInvoice', [
            'chat_id'        => $chatId,
            'title'          => $title,
            'description'    => $description,
            'payload'        => $payload,
            'provider_token' => '',
            'currency'       => 'XTR',
            'prices'         => [['label' => $label, 'amount' => $stars]],
        ]);
    }

    /** Answers a pre_checkout_query (must be called within 10 seconds). */
    function tg_answer_pre_checkout(string $token, string $queryId, bool $ok, ?string $error = null): array
    {
        $params = ['pre_checkout_query_id' => $queryId, 'ok' => $ok];
        if (!$ok && $error) {
            $params['error_message'] = $error;
        }
        return tg_json_call($token, 'answerPreCheckoutQuery', $params, 15);
    }

    /**
     * Uploads a local file to Telegram as a photo / video / document and returns the API response
     * (the response result contains the reusable file_id).
     */
    function tg_send_media_upload(string $token, $chatId, string $filePath, string $type, string $caption = '', string $parseMode = 'HTML', string $fileName = ''): array
    {
        $method = $type === 'photo' ? 'sendPhoto' : ($type === 'video' ? 'sendVideo' : 'sendDocument');
        $field  = $type === 'photo' ? 'photo' : ($type === 'video' ? 'video' : 'document');

        $params = [
            'chat_id' => $chatId,
            $field    => new CURLFile($filePath, '', $fileName !== '' ? $fileName : basename($filePath)),
        ];
        if ($caption !== '') {
            $params['caption'] = $caption;
            if ($parseMode !== '') {
                $params['parse_mode'] = $parseMode;
            }
        }
        return tg_api_call($token, $method, $params, 120);
    }

    /** Deletes a message (used to remove the temporary upload message after grabbing its file_id). */
    function tg_delete_message(string $token, $chatId, int $messageId): array
    {
        return tg_json_call($token, 'deleteMessage', ['chat_id' => $chatId, 'message_id' => $messageId], 15);
    }

    /** Sends a photo / video / document to a chat using a previously uploaded file_id. */
    function tg_send_by_file_id(string $token, $chatId, string $type, string $fileId, string $caption = '', string $parseMode = 'HTML'): array
    {
        $method = $type === 'photo' ? 'sendPhoto' : ($type === 'video' ? 'sendVideo' : 'sendDocument');
        $field  = $type === 'photo' ? 'photo' : ($type === 'video' ? 'video' : 'document');

        $params = [
            'chat_id' => $chatId,
            $field    => $fileId,
        ];
        if ($caption !== '') {
            $params['caption'] = $caption;
            if ($parseMode !== '') {
                $params['parse_mode'] = $parseMode;
            }
        }
        return tg_api_call($token, $method, $params, 60);
    }

    /**
     * Sends one message (text and/or media by file_id) to several chat IDs in parallel
     * using curl_multi. Returns decoded Telegram responses in the same order as $chatIds.
     *
     * @param array $chatIds list of chat ids
     * @param string $text   message text or caption
     * @param string $parseMode 'HTML' | 'Markdown' | ''
     * @param string|null $fileId uploaded file_id (null = text only)
     * @param string|null $fileType 'photo' | 'video' | 'document'
     */
    function tg_broadcast_batch(string $token, array $chatIds, string $text, string $parseMode = 'HTML', ?string $fileId = null, ?string $fileType = null): array
    {
        if (empty($chatIds)) {
            return [];
        }

        $base = 'https://api.telegram.org/bot' . $token . '/';

        if ($fileId !== null && $fileId !== '' && in_array($fileType, ['photo', 'video', 'document'], true)) {
            $method = $fileType === 'photo' ? 'sendPhoto' : ($fileType === 'video' ? 'sendVideo' : 'sendDocument');
            $field  = $fileType === 'photo' ? 'photo' : ($fileType === 'video' ? 'video' : 'document');
        } else {
            $method = 'sendMessage';
            $field  = null;
        }

        $multiHandle = curl_multi_init();
        $handles = [];

        foreach (array_values($chatIds) as $i => $chatId) {
            $params = ['chat_id' => $chatId];
            if ($method === 'sendMessage') {
                $params['text'] = $text;
                if ($parseMode !== '') {
                    $params['parse_mode'] = $parseMode;
                }
                $params['disable_web_page_preview'] = 'true';
            } else {
                $params[$field] = $fileId;
                if ($text !== '') {
                    $params['caption'] = $text;
                    if ($parseMode !== '') {
                        $params['parse_mode'] = $parseMode;
                    }
                }
            }

            $ch = curl_init($base . $method);
            curl_setopt_array($ch, [
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => $params,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_TIMEOUT        => 60,
            ]);
            curl_multi_add_handle($multiHandle, $ch);
            $handles[$i] = $ch;
        }

        $running = null;
        do {
            curl_multi_exec($multiHandle, $running);
            if ($running > 0) {
                curl_multi_select($multiHandle, 1.0);
            }
        } while ($running > 0);

        $results = [];
        foreach ($handles as $i => $ch) {
            $body = curl_multi_getcontent($ch);
            $data = json_decode((string)$body, true);
            if (!is_array($data)) {
                $data = [
                    'ok'          => false,
                    'description' => curl_error($ch) ?: 'Invalid response from Telegram.',
                ];
            }
            $results[$i] = $data;
            curl_multi_remove_handle($multiHandle, $ch);
            curl_close($ch);
        }
        curl_multi_close($multiHandle);

        return $results;
    }
}
