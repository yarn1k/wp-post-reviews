<?php

namespace WPPostReviews\Shortcode;

use WPPostReviews\Service\ReviewService;

class ReviewShortcode
{
    private ReviewService $service;

    public function __construct(ReviewService $service)
    {
        $this->service = $service;
        add_shortcode('post_reviews', [$this, 'render']);
        add_action('wp_enqueue_scripts', [$this, 'enqueueScripts']);
    }

    public function enqueueScripts(): void
    {
        if (!is_singular('post')) {
            return;
        }

        wp_enqueue_style(
            'wppr-reviews-style',
            plugins_url('../../assets/reviews.css', __FILE__),
            [],
            '1.0'
        );

        wp_enqueue_script(
            'wppr-reviews',
            plugins_url('../../assets/reviews.js', __FILE__),
            [],
            '1.0',
            true
        );

        wp_localize_script('wppr-reviews', 'wppr', [
            'endpoint' => esc_url_raw(rest_url('reviews/v1/reviews')),
            'nonce' => wp_create_nonce('wp_rest'),
        ]);
    }


    public function render(): string
    {
        if (!is_singular('post')) {
            return '';
        }

        $reviews = $this->service->getApprovedByPost(get_the_ID());

        ob_start();
        include WPPR_PLUGIN_DIR . 'templates/form.php';
        include WPPR_PLUGIN_DIR . 'templates/list.php';

        return ob_get_clean();
    }
}
