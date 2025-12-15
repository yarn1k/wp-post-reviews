<?php

namespace WPPostReviews;

class Activator
{
    public static function activate(): void
    {
        global $wpdb;

        $table   = $wpdb->prefix . 'post_reviews';
        $charset = $wpdb->get_charset_collate();

        $sql = "
            CREATE TABLE {$table} (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                post_id BIGINT UNSIGNED NOT NULL,
                name VARCHAR(255) NOT NULL,
                text TEXT NOT NULL,
                rating TINYINT UNSIGNED NOT NULL,
                status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY post_id (post_id),
                KEY status (status),
                KEY created_at (created_at)
            ) {$charset};
        ";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);

        update_option('wppr_db_version', '1.0');
    }
}
