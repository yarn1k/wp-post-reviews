<?php

namespace WPPostReviews\Controller;

use WP_REST_Request;
use WP_REST_Response;
use WPPostReviews\Service\ReviewService;

class ReviewController
{
    private ReviewService $service;

    public function __construct(ReviewService $service)
    {
        $this->service = $service;

        add_action('rest_api_init', [$this, 'registerRoutes']);
    }

    public function registerRoutes()
    {
        register_rest_route('reviews/v1', '/reviews', [
            [
                'methods' => 'GET',
                'callback' => [$this, 'get'],
                'args' => [
                    'post_id' => [
                        'required' => true,
                        'sanitize_callback' => 'absint',
                    ],
                ],
            ],
            [
                'methods' => 'POST',
                'callback' => [$this, 'post'],
                'permission_callback' => [$this, 'checkNonce'],
            ],
        ]);

        register_rest_route('reviews/v1', '/reviews/(?P<id>\d+)', [
            [
                'methods' => 'PATCH',
                'callback' => [$this, 'patch'],
                'permission_callback' => function () {
                    return current_user_can('manage_options');
                },
            ],
        ]);
    }

    public function get(WP_REST_Request $request): WP_REST_Response
    {
        $postId = (int) $request->get_param('post_id');

        if (!$postId || !get_post($postId)) {
            return new WP_REST_Response(
                ['error' => 'Invalid post_id'],
                400
            );
        }

        return new WP_REST_Response(
            $this->service->getApprovedByPost($postId),
            200
        );
    }

    public function post(WP_REST_Request $request): WP_REST_Response
    {
        try {
            $id = $this->service->add($request->get_params());

            return new WP_REST_Response(
                ['success' => true, 'id' => $id],
                201
            );
        } catch (\Exception $e) {
            return new WP_REST_Response(
                ['success' => false, 'error' => $e->getMessage()],
                400
            );
        }
    }

    public function patch(WP_REST_Request $request): WP_REST_Response
    {
        $id = (int) $request['id'];
        $status = sanitize_text_field($request['status']);

        if (!$this->service->updateStatus($id, $status)) {
            return new WP_REST_Response(
                ['error' => 'Invalid status or review not found'],
                400
            );
        }

        return new WP_REST_Response(
            ['success' => true],
            200
        );
    }

    public function checkNonce(): bool
    {
        return wp_verify_nonce(
            $_SERVER['HTTP_X_WP_NONCE'] ?? '',
            'wp_rest'
        );
    }
}
