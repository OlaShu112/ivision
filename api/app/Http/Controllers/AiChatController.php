<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Store;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Throwable;

class AiChatController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | IVISION AI Chat Endpoint
    |--------------------------------------------------------------------------
    */

    public function chat(Request $request): JsonResponse
    {
        $validated = $request->validate([

            'message' => [
                'required',
                'string',
                'max:1000',
            ],

            'store' => [
                'nullable',
                'string',
                'max:255',
            ],

            'history' => [
                'sometimes',
                'array',
                'max:10',
            ],

            'history.*.role' => [
                'required',
                'in:user,assistant',
            ],

            'history.*.content' => [
                'required',
                'string',
                'max:2000',
            ],

        ]);

        $message = trim($validated['message']);

        if ($message === '') {
            throw ValidationException::withMessages([
                'message' => 'Please enter a valid message.',
            ]);
        }

        $history = $validated['history'] ?? [];

        /*
        |--------------------------------------------------------------------------
        | Resolve Independent Business
        |--------------------------------------------------------------------------
        */

        $store = null;

        if (! empty($validated['store'])) {

            $store = Store::active()
                ->where('slug', $validated['store'])
                ->firstOrFail();
        }

        /*
        |--------------------------------------------------------------------------
        | Build Verified Context
        |--------------------------------------------------------------------------
        */

        $context = [

            'platform' => [
                'name' => config('app.name', 'IVISION'),
                'description' =>
                    'Intelligent Digital Technology',
            ],

            'mode' => $store
                ? 'business'
                : 'platform',

            'store' => $store
                ? $this->getStoreInformation($store)
                : null,

            'products' => $store
                ? $this->getProductCatalogue(
                    $store,
                    $message
                )
                : [],

        ];

        /*
         * Limit context without truncating JSON
         * into an invalid document.
         */

        do {

            $encodedContext = json_encode(
                $context,
                JSON_UNESCAPED_UNICODE |
                JSON_INVALID_UTF8_SUBSTITUTE
            );

            if ($encodedContext === false) {
                return response()->json([
                    'reply' =>
                        'IVISION AI is temporarily unavailable.',
                ], 503);
            }

            if (mb_strlen($encodedContext) <= 20000) {
                break;
            }

            if (empty($context['products'])) {
                return response()->json([
                    'reply' =>
                        'The business information could not be processed.',
                ], 503);
            }

            array_pop($context['products']);

        } while (true);

        /*
        |--------------------------------------------------------------------------
        | Connect to IVISION AI Service
        |--------------------------------------------------------------------------
        */

        try {

            $baseUrl = rtrim(
                config(
                    'services.ivision_ai.url',
                    'http://127.0.0.1:8001'
                ),
                '/'
            );

            $http = Http::acceptJson()
                ->connectTimeout(5)
                ->timeout(
                    config(
                        'services.ivision_ai.timeout',
                        130
                    )
                );

            $serviceKey = config(
                'services.ivision_ai.key'
            );

            if (! empty($serviceKey)) {

                $http = $http->withHeaders([
                    'X-AI-Service-Key' => $serviceKey,
                ]);
            }

            $response = $http->post(
                $baseUrl . '/chat',
                [
                    'message' => $message,
                    'history' => $history,
                    'context' => $encodedContext,
                ]
            );

            if ($response->failed()) {

                Log::warning(
                    'IVISION AI request failed',
                    [
                        'status' => $response->status(),
                        'store_id' => $store?->id,
                    ]
                );

                return response()->json([
                    'reply' =>
                        'IVISION AI is temporarily unavailable. Please try again.',
                ], 503);
            }

            $reply = $response->json('reply');

            if (
                ! is_string($reply) ||
                trim($reply) === ''
            ) {

                return response()->json([
                    'reply' =>
                        'I could not generate a response. Please try again.',
                ], 503);
            }

            return response()->json([

                'reply' => trim($reply),

                'assistant' => 'IVISION AI',

                'mode' => $store
                    ? 'business'
                    : 'platform',

                'store' => $store
                    ? [
                        'id' => $store->id,
                        'name' => $store->name,
                        'slug' => $store->slug,
                    ]
                    : null,

            ]);

        } catch (Throwable $exception) {

            Log::error(
                'IVISION AI connection failed',
                [
                    'exception' => get_class($exception),
                    'store_id' => $store?->id,
                ]
            );

            return response()->json([
                'reply' =>
                    'IVISION AI is temporarily unavailable. Please try again.',
            ], 503);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Public Business Information
    |--------------------------------------------------------------------------
    */

    private function getStoreInformation(
        Store $store
    ): array {

        return [

            'name' => $store->name,

            'slug' => $store->slug,

            'type' => $store->type,

            'tagline' => mb_substr(
                strip_tags(
                    (string) $store->tagline
                ),
                0,
                500
            ),

            'business_category' =>
                $store->businessCategory?->name,

        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Tenant-Isolated Product Retrieval
    |--------------------------------------------------------------------------
    */

    private function getProductCatalogue(
        Store $store,
        string $question
    ): array {

        $keywords = $this->extractKeywords(
            $question
        );

        $query = Product::active()
            ->where('store_id', $store->id)
            ->with([
                'brand',
                'category',
                'variants',
            ]);

        if (! empty($keywords)) {

            $query->where(
                function ($builder) use ($keywords) {

                    foreach ($keywords as $keyword) {

                        $builder->orWhere(
                            'name',
                            'like',
                            '%' . $keyword . '%'
                        );

                        $builder->orWhere(
                            'description',
                            'like',
                            '%' . $keyword . '%'
                        );
                    }
                }
            );
        }

        $products = $query
            ->limit(8)
            ->get();

        if ($products->isEmpty()) {

            $products = Product::active()
                ->where('store_id', $store->id)
                ->with([
                    'brand',
                    'category',
                    'variants',
                ])
                ->limit(8)
                ->get();
        }

        return $products->map(
            function ($product) {

                return [

                    'name' => $product->name,

                    'slug' => $product->slug,

                    'description' => mb_substr(
                        strip_tags(
                            (string) $product->description
                        ),
                        0,
                        350
                    ),

                    'brand' =>
                        $product->brand?->name,

                    'category' =>
                        $product->category?->name,

                    'variants' => $product->variants
                        ->take(10)
                        ->map(function ($variant) {

                            $attributes =
                                $variant->getAttributes();

                            $data = [];

                            foreach ([
                                'name',
                                'size',
                                'size_ml',
                                'colour',
                                'color',
                                'price',
                                'sale_price',
                                'stock',
                                'stock_quantity',
                            ] as $field) {

                                if (
                                    array_key_exists(
                                        $field,
                                        $attributes
                                    )
                                ) {

                                    $data[$field] =
                                        $attributes[$field];
                                }
                            }

                            return $data;

                        })->values()->all(),

                ];
            }
        )->values()->all();
    }

    /*
    |--------------------------------------------------------------------------
    | General Search Keywords
    |--------------------------------------------------------------------------
    */

    private function extractKeywords(
        string $question
    ): array {

        $stopWords = [
            'what',
            'which',
            'where',
            'when',
            'with',
            'have',
            'your',
            'about',
            'would',
            'could',
            'please',
            'recommend',
            'looking',
            'need',
            'want',
            'show',
            'some',
            'that',
            'this',
            'there',
            'does',
            'best',
            'good',
            'price',
            'prices',
            'available',
            'availability',
        ];

        $words = preg_split(
            '/[^\p{L}\p{N}]+/u',
            mb_strtolower($question),
            -1,
            PREG_SPLIT_NO_EMPTY
        );

        $keywords = array_filter(
            $words ?: [],
            fn ($word) =>
                mb_strlen($word) >= 3 &&
                ! in_array(
                    $word,
                    $stopWords,
                    true
                )
        );

        return array_slice(
            array_values(
                array_unique($keywords)
            ),
            0,
            5
        );
    }
}