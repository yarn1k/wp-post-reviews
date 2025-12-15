<?php

namespace WPPostReviews\Service;

use WPPostReviews\Repository\ReviewRepository;

class ReviewService
{
    private ReviewRepository $repository;

    private const ALLOWED_STATUSES = ['pending', 'approved', 'rejected'];

    public function __construct(ReviewRepository $repository)
    {
        $this->repository = $repository;
    }

    public function add(array $data): bool
    {
        if (empty($data['name']) || empty($data['text']) || empty($data['post_id'])) {
            return false;
        }

        $postId = (int) $data['post_id'];

        if (!$postId || !get_post($postId) || get_post_type($postId) !== 'post') {
            return false;
        }

        $rating = (int) ($data['rating'] ?? 0);

        if ($rating < 1 || $rating > 5) {
            return false;
        }

        $this->repository->create([
            'post_id' => $postId,
            'name' => sanitize_text_field($data['name']),
            'text' => wp_kses_post($data['text']),
            'rating' => $rating,
        ]);

        return true;
    }

    public function getApprovedByPost(int $postId): array
    {
        if (!$postId || !get_post($postId)) {
            return [];
        }

        return $this->repository->getApprovedByPost($postId);
    }

    public function updateStatus(int $id, string $status): bool
    {
        if ($id <= 0 || !in_array($status, self::ALLOWED_STATUSES, true)) {
            return false;
        }

        $this->repository->updateStatus($id, $status);

        return true;
    }
}
