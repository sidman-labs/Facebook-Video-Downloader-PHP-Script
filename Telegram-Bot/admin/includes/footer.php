<?php
/**
 * @File Name: TG Admin Footer - Shared Footer
 * @project: FB2Mate - Facebook Video Downloader
 * @author: Saieed Rahman
 * @copyright: SidMan Labs 2027
 * @description: Closes the Telegram bot admin pages and renders the bot admin footer (app name, version, copyright and WhatsApp support).
 */
$footerYear = date('Y');
?>
</main>
<footer class="erp-footer">
    <div class="erp-footer-inner">
        <span class="footer-app-name">FB2MATE Bot <span class="footer-version">v2.0</span></span>
        <span class="footer-sep">&bull;</span>
        <span class="footer-copy">&copy; <?php echo tg_e($footerYear); ?> SidMan Solution <?php echo tg_e($footerYear); ?></span>
        <span class="footer-sep d-none d-md-inline">&bull;</span>
        <span class="footer-contact d-none d-md-inline">
            Support: <a href="https://wa.me/97466489944" target="_blank" rel="noopener" class="footer-wa">
                <i class="fa-brands fa-whatsapp"></i> Saieed Rahman
            </a>
        </span>
    </div>
</footer>
<style>
    .erp-footer { margin-top: 40px; padding: 18px 16px 8px; border-top: 1px solid #e5eaf4; text-align: center; color: #7a8499; font-size: 12.5px; line-height: 1.7; }
    .erp-footer-inner { display: flex; flex-wrap: wrap; align-items: center; justify-content: center; gap: 6px 10px; }
    .footer-app-name { font-weight: 700; color: #1877F2; }
    .footer-version { display: inline-block; margin-left: 4px; padding: 1px 8px; border-radius: 999px; background: #e8f1fe; color: #0D5FD1; font-size: 11px; font-weight: 700; vertical-align: middle; }
    .footer-sep { color: #c0c8d8; }
    .footer-wa { color: #1877F2; font-weight: 600; text-decoration: none; white-space: nowrap; }
    .footer-wa:hover { text-decoration: underline; }
    .footer-wa i { color: #25D366; margin-right: 3px; font-size: 14px; }
    @media (max-width: 768px) { .d-none.d-md-inline { display: none !important; } }
</style>
</body>
</html>
