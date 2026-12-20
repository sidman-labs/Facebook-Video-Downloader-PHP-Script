<?php
/**
 * @File Name: Admin Footer - Shared Footer
 * @project: FB2Mate - Facebook Video Downloader
 * @author: Saieed Rahman
 * @copyright: SidMan Labs 2027
 * @description: Closes the main content area and renders the admin footer with app name/version, copyright and WhatsApp support contact.
 */
$footerBrand   = $brandName ?? (defined('APP_NAME') ? APP_NAME : 'FB2MATE');
$footerVersion = defined('ADMIN_VERSION') ? ADMIN_VERSION : '2.0';
$footerCopy    = defined('APP_COPY') ? APP_COPY : 'SidMan Solution 2026';
?>
</main>
    <!-- FOOTER -->
    <footer class="erp-footer">
      <div class="erp-footer-inner">
        <span class="footer-app-name"><?php echo e($footerBrand); ?> <span class="footer-version">v<?php echo e($footerVersion); ?></span></span>
        <span class="footer-copy">&copy; <?php echo e(date('Y')); ?> <?php echo e($footerCopy); ?></span>
        <span class="footer-contact d-none d-md-inline">
          Support: <a href="https://wa.me/97466489944" target="_blank" rel="noopener" class="footer-wa">
            <i class="fa-brands fa-whatsapp"></i> Saieed Rahman
          </a>
        </span>
      </div>
    </footer>
<style>
    .erp-footer {
        margin-top: 40px;
        padding: 18px 0 8px;
        background: linear-gradient(90deg, #f5f8ff 0%, #edf4ff 50%, #f5f8ff 100%);
        border-top: 1px solid #e5eaf4;
        text-align: center;
        color: #7a8499;
        font-size: 12.5px;
        line-height: 1.7;
    }
    .erp-footer-inner {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        align-items: center;
        gap: 10px;
    }
    .footer-app-name { font-weight: 700; color: #1877F2; text-align: left; }
    .footer-version {
        display: inline-block;
        margin-left: 4px;
        padding: 1px 8px;
        border-radius: 999px;
        background: #e8f1fe;
        color: #0D5FD1;
        font-size: 11px;
        font-weight: 700;
        vertical-align: middle;
    }
    .footer-copy { color: #7a8499; text-align: center; }
    .footer-contact { color: #7a8499; text-align: right; }
    .footer-wa {
        color: #1877F2;
        font-weight: 600;
        text-decoration: none;
        white-space: nowrap;
    }
    .footer-wa:hover { text-decoration: underline; }
    .footer-wa i { color: #25D366; margin-right: 3px; font-size: 14px; }
    .erp-footer { padding-left: 16px; padding-right: 16px; }
    @media (max-width: 768px) {
        .d-none.d-md-inline { display: none !important; }
        .erp-footer-inner { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .footer-copy { text-align: right; }
    }
</style>
</body>
</html>
