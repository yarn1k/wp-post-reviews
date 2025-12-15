<?php

namespace WPPostReviews\Admin;

use WP_List_Table;
use WPPostReviews\Repository\ReviewRepository;

if (!class_exists('WP_List_Table')) {
    require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

class ReviewsTable extends WP_List_Table
{
    private ReviewRepository $repository;

    public function __construct(ReviewRepository $repository)
    {
        parent::__construct([
            'singular' => 'review',
            'plural' => 'reviews',
        ]);

        $this->repository = $repository;
    }

    public function get_columns(): array
    {
        return [
            'cb' => '<input type="checkbox" />',
            'id' => 'ID',
            'name' => 'Имя',
            'text' => 'Отзыв',
            'rating' => 'Оценка',
            'status' => 'Статус',
            'post_id' => 'Пост',
            'created_at' => 'Дата',
        ];
    }

    public function get_sortable_columns(): array
    {
        return [
            'id' => ['id', true],
            'name' => ['name', false],
            'rating' => ['rating', false],
            'status' => ['status', false],
            'created_at' => ['created_at', false],
        ];
    }

    protected function get_bulk_actions(): array
    {
        return [
            'approve' => 'Одобрить',
            'reject' => 'Отклонить',
            'delete' => 'Удалить',
        ];
    }

    protected function column_cb($item): string
    {
        return sprintf('<input type="checkbox" name="ids[]" value="%d" />', $item['id']);
    }

    protected function column_id($item): string
    {
        return esc_html($item['id']);
    }

    protected function column_name($item): string
    {
        $nonce = wp_create_nonce('wppr_single_action');

        $actions = [
            'wppr_approve' => sprintf(
                '<a href="%s">Одобрить</a>',
                admin_url("admin-post.php?action=wppr_action&action_type=approve&id={$item['id']}&_wpnonce={$nonce}")
            ),
            'wppr_reject' => sprintf(
                '<a href="%s">Отклонить</a>',
                admin_url("admin-post.php?action=wppr_action&action_type=reject&id={$item['id']}&_wpnonce={$nonce}")
            ),
            'wppr_delete' => sprintf(
                '<a href="%s">Удалить</a>',
                admin_url("admin-post.php?action=wppr_action&action_type=delete&id={$item['id']}&_wpnonce={$nonce}")
            ),
        ];

        return sprintf('%s %s', esc_html($item['name']), $this->row_actions($actions));
    }

    protected function column_text($item): string
    {
        return esc_html($item['text']);
    }

    protected function column_rating($item): string
    {
        return (int) $item['rating'];
    }

    protected function column_status($item): string
    {
        return ucfirst($item['status']);
    }

    protected function column_post_id($item): string
    {
        return sprintf(
            '<a href="%s" target="_blank">%d</a>',
            get_permalink($item['post_id']),
            $item['post_id']
        );
    }

    protected function column_created_at($item): string
    {
        return esc_html($item['created_at']);
    }

    protected function extra_tablenav($which)
    {
        if ($which !== 'top') {
            return;
        }

        $status = $_GET['wppr_status'] ?? '';
        $rating = $_GET['wppr_rating'] ?? '';
        $name = $_GET['wppr_name'] ?? '';
        ?>
        <div class="alignleft actions">
            <input type="text"
                   name="wppr_name"
                   placeholder="Имя"
                   value="<?php echo esc_attr($name); ?>">

            <select name="wppr_status">
                <option value="">Все статусы</option>
                <option value="pending" <?php selected($status, 'pending'); ?>>На модерации</option>
                <option value="approved" <?php selected($status, 'approved'); ?>>Одобрен</option>
                <option value="rejected" <?php selected($status, 'rejected'); ?>>Отклонён</option>
            </select>

            <select name="wppr_rating">
                <option value="">Все оценки</option>
                <?php for ($i = 1; $i <= 5; $i++): ?>
                    <option value="<?php echo $i; ?>" <?php selected($rating, $i); ?>>
                        <?php echo $i; ?>
                    </option>
                <?php endfor; ?>
            </select>

            <?php submit_button('Фильтр', '', 'filter_action', false); ?>
        </div>
        <?php
    }

    public function process_bulk_action()
    {
        if (!isset($_POST['wppr_nonce']) || !wp_verify_nonce($_POST['wppr_nonce'], 'wppr_bulk_action')) {
            return;
        }

        $action = $this->current_action();
        $ids = $_POST['ids'] ?? [];

        if (!empty($ids) && is_array($ids)) {
            foreach ($ids as $id) {
                match ($action) {
                    'approve' => $this->repository->updateStatus($id, 'approved'),
                    'reject' => $this->repository->updateStatus($id, 'rejected'),
                    'delete' => $this->repository->delete($id),
                    default => null,
                };
            }
        }
    }


    public function prepare_items()
    {
        $this->process_bulk_action();

        $perPage = 10;
        $currentPage = $this->get_pagenum();

        $args = [
            'status'  => $_POST['wppr_status'] ?? null,
            'rating'  => $_POST['wppr_rating'] ?? null,
            'name'    => $_POST['wppr_name'] ?? null,
            'orderby' => $_GET['orderby'] ?? 'created_at',
            'order'   => $_GET['order'] ?? 'DESC',
            'limit' => $perPage,
            'offset' => ($currentPage - 1) * $perPage,
        ];

        $this->items = $this->repository->getList($args);
        $totalItems = $this->repository->count($args);

        $this->set_pagination_args([
            'total_items' => $totalItems,
            'per_page' => $perPage,
        ]);

        $this->_column_headers = [
            $this->get_columns(),
            [],
            $this->get_sortable_columns(),
        ];
    }
}
