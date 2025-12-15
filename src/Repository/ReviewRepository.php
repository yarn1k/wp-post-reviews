<?php

namespace WPPostReviews\Repository;

use wpdb;

class ReviewRepository
{
    private string $table;
    private wpdb $wpdb;

    private const ALLOWED_STATUSES = ['pending', 'approved', 'rejected'];
    private const ALLOWED_ORDERBY = ['id', 'name', 'rating', 'status', 'created_at'];

    public function __construct(wpdb $wpdb = null)
    {
        $this->wpdb  = $wpdb ?? $GLOBALS['wpdb'];
        $this->table = $this->wpdb->prefix . 'post_reviews';
    }

    public function create(array $data): int
    {
        $this->wpdb->insert(
            $this->table,
            [
                'post_id' => (int) $data['post_id'],
                'name' => sanitize_text_field($data['name']),
                'text' => wp_kses_post($data['text']),
                'rating' => (int) $data['rating'],
                'status' => 'pending',
                'created_at' => current_time('mysql'),
            ],
            ['%d', '%s', '%s', '%d', '%s', '%s']
        );

        return $this->wpdb->insert_id;
    }

    public function getApprovedByPost(int $postId): array
    {
        return $this->wpdb->get_results(
            $this->wpdb->prepare(
                "SELECT * FROM {$this->table}
                 WHERE post_id = %d AND status = 'approved'
                 ORDER BY created_at DESC",
                $postId
            ),
            ARRAY_A
        );
    }

    public function getList(array $args): array
    {
        $whereData = $this->buildWhere($args);

        $orderby = in_array($args['orderby'] ?? '', self::ALLOWED_ORDERBY, true)
            ? $args['orderby']
            : 'created_at';

        $order = strtoupper($args['order'] ?? 'DESC') === 'ASC' ? 'ASC' : 'DESC';

        $limit  = isset($args['limit']) ? (int) $args['limit'] : 10;
        $offset = isset($args['offset']) ? (int) $args['offset'] : 0;

        $sql = "
        SELECT * FROM {$this->table}
        {$whereData['sql']}
        ORDER BY {$orderby} {$order}
        LIMIT %d OFFSET %d
        ";

        $values = array_merge(
            $whereData['values'],
            [$limit, $offset]
        );

        return $this->wpdb->get_results(
            $this->wpdb->prepare($sql, $values),
            ARRAY_A
        );
    }

    public function count(array $args): int
    {
        $whereData = $this->buildWhere($args);

        $sql = "
        SELECT COUNT(*)
        FROM {$this->table}
        {$whereData['sql']}
        ";

        return (int) $this->wpdb->get_var(
            $this->wpdb->prepare($sql, $whereData['values'])
        );
    }

    private function buildWhere(array $args): array
    {
        $where = [];
        $values = [];

        if (!empty($args['status']) && in_array($args['status'], self::ALLOWED_STATUSES, true)) {
            $where[] = 'status = %s';
            $values[] = $args['status'];
        }

        if (!empty($args['rating'])) {
            $where[] = 'rating = %d';
            $values[] = (int) $args['rating'];
        }

        if (!empty($args['name'])) {
            $where[] = 'name LIKE %s';
            $values[] = '%' . $this->wpdb->esc_like($args['name']) . '%';
        }

        return [
            'sql' => $where ? 'WHERE ' . implode(' AND ', $where) : '',
            'values' => $values,
        ];
    }


    public function updateStatus(int $id, string $status): void
    {
        if (!in_array($status, self::ALLOWED_STATUSES, true)) {
            return;
        }

        $this->wpdb->update(
            $this->table,
            ['status' => $status],
            ['id' => $id],
            ['%s'],
            ['%d']
        );
    }

    public function delete(int $id): void
    {
        $this->wpdb->delete(
            $this->table,
            ['id' => $id],
            ['%d']
        );
    }
}
