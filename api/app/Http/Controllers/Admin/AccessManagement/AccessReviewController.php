<?php

namespace App\Http\Controllers\Admin\AccessManagement;

use App\Http\Controllers\Controller;
use App\Services\AccessManagement\AccessReviewService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\Rule;

class AccessReviewController extends Controller
{
    public function __construct(
        private readonly AccessReviewService $reviews
    ) {
    }

    private function respond(
        array $data,
        int $status = 200
    ): JsonResponse {
        return response()
            ->json($data, $status)
            ->header('Cache-Control', 'no-store, private')
            ->header('X-Content-Type-Options', 'nosniff');
    }

    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],

            'status' => [
                'nullable',
                Rule::in([
                    'pending',
                    'in_progress',
                    'completed',
                    'cancelled',
                ]),
            ],

            'user_id' => ['nullable', 'integer', 'min:1'],
            'overdue' => ['nullable', 'boolean'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        return $this->respond(
            $this->reviews->index(
                $request->user(),
                $filters
            )
        );
    }

    public function show(
        Request $request,
        int $reviewId
    ): JsonResponse {
        return $this->respond([
            'data' => $this->reviews->show(
                $request->user(),
                $reviewId
            ),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'user_id' => ['required', 'integer', 'min:1'],
            'due_at' => ['required', 'date', 'after:now'],
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        return $this->respond([
            'message' => 'Access review created.',
            'data' => $this->reviews->create(
                $request->user(),
                $data
            ),
        ], 201);
    }

    public function start(
        Request $request,
        int $reviewId
    ): JsonResponse {
        return $this->change(
            $request,
            $reviewId,
            'start'
        );
    }

    public function complete(
        Request $request,
        int $reviewId
    ): JsonResponse {
        return $this->change(
            $request,
            $reviewId,
            'complete'
        );
    }

    public function cancel(
        Request $request,
        int $reviewId
    ): JsonResponse {
        return $this->change(
            $request,
            $reviewId,
            'cancel'
        );
    }

    private function change(
        Request $request,
        int $reviewId,
        string $action
    ): JsonResponse {
        $rules = [
            'reason' => [
                'required',
                'string',
                'min:5',
                'max:500',
            ],
        ];

        if ($action === 'complete') {
            $rules['outcome'] = [
                'required',
                Rule::in(AccessReviewService::OUTCOMES),
            ];
        }

        $data = $request->validate($rules);

        return $this->respond([
            'message' => 'Access review updated.',
            'data' => $this->reviews->transition(
                $request->user(),
                $reviewId,
                $action,
                $data
            ),
        ]);
    }
}