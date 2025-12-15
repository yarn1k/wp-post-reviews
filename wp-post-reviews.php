<?php
/**
 * Plugin Name: WP Post Reviews
 * Description: Reviews with moderation for posts
 * Version: 1.0.0
 * Requires PHP: 8.0
 */

defined('ABSPATH') || exit;

define('WPPR_PLUGIN_DIR', plugin_dir_path(__FILE__));

require_once WPPR_PLUGIN_DIR . 'src/Activator.php';
require_once WPPR_PLUGIN_DIR . 'src/Deactivator.php';

require_once WPPR_PLUGIN_DIR . 'src/Repository/ReviewRepository.php';
require_once WPPR_PLUGIN_DIR . 'src/Service/ReviewService.php';

require_once WPPR_PLUGIN_DIR . 'src/Controller/ReviewController.php';
require_once WPPR_PLUGIN_DIR . 'src/Admin/AdminPage.php';
require_once WPPR_PLUGIN_DIR . 'src/Admin/ReviewsTable.php';
require_once WPPR_PLUGIN_DIR . 'src/Shortcode/ReviewShortcode.php';

use WPPostReviews\Activator;
use WPPostReviews\Deactivator;
use WPPostReviews\Repository\ReviewRepository;
use WPPostReviews\Service\ReviewService;
use WPPostReviews\Controller\ReviewController;
use WPPostReviews\Shortcode\ReviewShortcode;
use WPPostReviews\Admin\AdminPage;

register_activation_hook(__FILE__, [Activator::class, 'activate']);
register_deactivation_hook(__FILE__, [Deactivator::class, 'deactivate']);

add_action('plugins_loaded', function () {
    $repository = new ReviewRepository();
    $service = new ReviewService($repository);

    new ReviewController($service);
    new ReviewShortcode($service);

    if (is_admin()) {
        new AdminPage($repository);
    }
});
