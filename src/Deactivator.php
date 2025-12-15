<?php

namespace WPPostReviews;

class Deactivator
{
    public static function deactivate(): void
    {
        delete_option('wppr_db_version');
    }
}
