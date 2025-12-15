<?php

namespace WPPostReviews\Admin;

use WPPostReviews\Repository\ReviewRepository;

class AdminPage
{
    private ReviewRepository $repository;

    public function __construct(ReviewRepository $repository)
    {
        $this->repository = $repository;

        add_action('admin_menu', [$this, 'menu']);
        add_action('admin_post_wppr_action', [$this, 'handleSingleAction']);
    }

    public function menu(): void
    {
        add_menu_page(
            'Отзывы',
            'Отзывы',
            'manage_options',
            'wppr_reviews',
            [$this, 'render']
        );
    }

    public function render(): void
    {
        if (!current_user_can('manage_options')) {
            return;
        }

        $table = new ReviewsTable($this->repository);
        $table->prepare_items();
        ?>

        <div class="wrap">
            <h1>Модерация отзывов</h1>

            <form method="post">
                <input type="hidden" name="page" value="wppr_reviews">

                <?php
                wp_nonce_field('wppr_bulk_action', 'wppr_nonce');
                $table->display();
                ?>
            </form>
        </div>

        <?php
    }

    public function handleSingleAction(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die('Access denied');
        }

        check_admin_referer('wppr_single_action');

        $id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
        $action = sanitize_text_field($_GET['action_type'] ?? '');

        if (!$id) {
            wp_redirect(admin_url('admin.php?page=wppr_reviews'));
            exit;
        }

        match ($action) {
            'approve' => $this->repository->updateStatus($id, 'approved'),
            'reject'  => $this->repository->updateStatus($id, 'rejected'),
            'delete'  => $this->repository->delete($id),
            default   => null,
        };

        wp_redirect(admin_url('admin.php?page=wppr_reviews'));
        exit;
    }
}
