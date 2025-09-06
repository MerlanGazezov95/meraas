<?php
add_action('wp_enqueue_scripts', 'meraas_scripts');

function meraas_scripts() {
    // === СТИЛИ ===

    //  Критические стили (fonts, header, hero) — без defer
    wp_enqueue_style('meraas-critical-style', get_stylesheet_uri());

    // Swiper (грузим раньше, чтобы переопределить в style.min.css)
    wp_enqueue_style('meraas-swiper-style', 'https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css', array(), null, 'all');

    
    // Основной style.min.css (должен идти ПОСЛЕ библиотек)
    wp_enqueue_style('meraas-main-style', get_template_directory_uri() . '/assets/css/style.min.css', array('meraas-swiper-style'), null, 'all');

    // === СКРИПТЫ ===

    wp_enqueue_script('meraas-swiper-script', 'https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js', array(), null, true);
 
    wp_enqueue_script('meraas-main-script', get_template_directory_uri() . '/assets/js/main.min.js', array(), null, true);
}
add_action('wp_enqueue_scripts', 'meraas_scripts');

// === Отложенная загрузка только НЕ-критичных стилей ===
add_filter('style_loader_tag', 'meraas_defer_styles', 10, 4);
function meraas_defer_styles($html, $handle, $href, $media) {
    $defer_handles = array(
        'meraas-swiper-style', 
        'meraas-main-style'
    );

    if (in_array($handle, $defer_handles)) {
        return "<link rel='preload' as='style' href='{$href}' onload=\"this.onload=null;this.rel='stylesheet'\">";
    }

    return $html;
} 


add_filter('wpcf7_autop_or_not', '__return_false');

// === Интервал каждые 22 часа для WP-Cron ===
add_filter('cron_schedules', 'add_22h_cron_interval');
function add_22h_cron_interval($schedules) {
    $schedules['every_22_hours'] = array(
        'interval' => 22 * 60 * 60,
        'display'  => 'Every 22 Hours'
    );
    return $schedules;
}
add_action('amocrm_refresh_token_event', 'run_amocrm_token_cron');
function run_amocrm_token_cron() {
    include get_template_directory() . '/amocrm-token-cron.php';
}

// === Подключение AmoCRM обработчика ===
// require_once get_template_directory() . '/amocrm-handler.php';


add_action('wpcf7_mail_sent', 'log_cf7_submission_data', 5);

function log_cf7_submission_data($cf7) {
    $submission = WPCF7_Submission::get_instance();
    if (!$submission) return;

    $data = $submission->get_posted_data();

    // Устанавливаем часовой пояс на Dubai
    $timezone = new DateTimeZone('Asia/Dubai');
    $now = new DateTime('now', $timezone);
    $date_str = $now->format('Y-m-d H:i:s');

    $log = "=== {$date_str} (Asia/Dubai) ===\n";
    $log .= "Referer: " . ($_SERVER['HTTP_REFERER'] ?? 'unknown') . "\n";
    $log .= print_r($data, true) . "\n\n";

    $log_file = WP_CONTENT_DIR . '/uploads/cf7-leads-log.txt';
    file_put_contents($log_file, $log, FILE_APPEND);
}

// require_once get_template_directory() . '/telegram-handler.php';

?>