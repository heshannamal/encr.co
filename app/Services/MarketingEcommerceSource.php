<?php

namespace App\Services;

use App\Models\MarketingSyncLog;
use App\Models\Order;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/**
 * Encore -> Mailchimp E-commerce mapper.
 *
 * This service is intentionally the only place that depends heavily on your
 * exact Encore order/product model fields. If your fields differ, change the
 * mapping here without changing the Mailchimp API service/controller.
 */
class MarketingEcommerceSource
{
    public function __construct(
        protected MailchimpMarketingService $mailchimp
    ) {
    }

    public function localCounts(): array
    {
        try {
            $orders = $this->orders();

            return [
                'orders' => $orders->count(),
                'customers' => $this->customersFromOrders($orders)->count(),
                'products' => $this->productsFromOrders($orders)->count(),
            ];
        } catch (Throwable $e) {
            return [
                'orders' => 0,
                'customers' => 0,
                'products' => 0,
                'error' => $e->getMessage(),
            ];
        }
    }

    public function sync(string $resource = 'all'): array
    {
        $listId = $this->mailchimp->defaultAudienceId();

        if (!$listId) {
            throw new RuntimeException(
                'No Mailchimp audience exists for this API key.'
            );
        }

        $store = $this->mailchimp->ensureStore($listId);

        $storeId = $store['id'] ?? config(
            'services.mailchimp.store.id',
            'encore-store'
        );

        $orders = $this->orders();

        $processed = 0;
        $failed = 0;
        $errors = [];

        $syncCustomers = in_array(
            $resource,
            ['all', 'customers', 'orders'],
            true
        );

        $syncProducts = in_array(
            $resource,
            ['all', 'products', 'orders'],
            true
        );

        $syncOrders = in_array(
            $resource,
            ['all', 'orders'],
            true
        );

        if ($syncCustomers) {
            foreach ($this->customersFromOrders($orders) as $customer) {
                try {
                    $this->mailchimp->upsertStoreCustomer(
                        $storeId,
                        $customer['id'],
                        $customer['payload']
                    );

                    $processed++;
                } catch (Throwable $e) {
                    $failed++;
                    $errors[] =
                        'Customer ' .
                        $customer['id'] .
                        ': ' .
                        $e->getMessage();
                }
            }
        }

        /*
         * Products/variants must exist before order lines reference them.
         */
        if ($syncProducts) {
            foreach ($this->productsFromOrders($orders) as $product) {
                try {
                    $this->mailchimp->upsertStoreProduct(
                        $storeId,
                        $product['id'],
                        $product['payload']
                    );

                    $processed++;
                } catch (Throwable $e) {
                    $failed++;
                    $errors[] =
                        'Product ' .
                        $product['id'] .
                        ': ' .
                        $e->getMessage();
                }
            }
        }

        if ($syncOrders) {
            foreach ($orders as $order) {
                $mapped = $this->mapOrder($order);

                if (!$mapped) {
                    $failed++;
                    $errors[] =
                        'Order ' .
                        ($order->id ?? '?') .
                        ': missing email/product/line information.';
                    continue;
                }

                try {
                    $this->mailchimp->upsertStoreOrder(
                        $storeId,
                        $mapped['id'],
                        $mapped['payload']
                    );

                    $processed++;
                } catch (Throwable $e) {
                    $failed++;
                    $errors[] =
                        'Order ' .
                        $mapped['id'] .
                        ': ' .
                        $e->getMessage();
                }
            }
        }

        $status = $failed > 0
            ? ($processed > 0 ? 'partial' : 'failed')
            : 'success';

        $log = MarketingSyncLog::create([
            'resource_type' => $resource,
            'status' => $status,
            'processed' => $processed,
            'failed' => $failed,
            'message' => $failed > 0
                ? implode("\n", array_slice($errors, 0, 20))
                : 'Mailchimp e-commerce sync completed.',
            'meta' => [
                'store_id' => $storeId,
                'audience_id' => $listId,
            ],
        ]);

        if ($failed > 0) {
            Log::warning(
                'Mailchimp e-commerce sync completed with failures.',
                [
                    'log_id' => $log->id,
                    'errors' => $errors,
                ]
            );
        }

        return [
            'status' => $status,
            'processed' => $processed,
            'failed' => $failed,
            'errors' => $errors,
        ];
    }

    protected function orders(): Collection
    {
        $limit = max(
            1,
            (int) config(
                'services.mailchimp.store.sync_limit',
                10
            )
        );

        return Order::with([
            'customerDetails',
            'userDetails',
            'orderItems.subProductDetail',
            'orderItems.sizeDetail',
        ])
            ->latest('id')
            ->limit($limit)
            ->get();
    }

    protected function customersFromOrders(Collection $orders): Collection
    {
        return $orders
            ->map(function ($order) {
                $email = $this->firstValue(
                    $order,
                    [
                        'customerDetails.email',
                        'customerDetails.email_address',
                        'userDetails.email',
                    ]
                );

                if (!$email) {
                    return null;
                }

                $customerId = (string) (
                    $order->user_id
                    ?? $this->firstValue(
                        $order,
                        [
                            'customerDetails.id',
                            'userDetails.id',
                        ]
                    )
                    ?? md5(strtolower($email))
                );

                return [
                    'id' => $customerId,
                    'payload' => [
                        'email_address' => $email,

                        /*
                         * False by default. Buying something does not itself
                         * mean marketing consent.
                         */
                        'opt_in_status' => (bool) config(
                            'services.mailchimp.store.opt_in_default',
                            false
                        ),

                        'first_name' => (string) (
                            $this->firstValue(
                                $order,
                                [
                                    'customerDetails.first_name',
                                    'userDetails.first_name',
                                ]
                            ) ?? ''
                        ),

                        'last_name' => (string) (
                            $this->firstValue(
                                $order,
                                [
                                    'customerDetails.last_name',
                                    'userDetails.last_name',
                                ]
                            ) ?? ''
                        ),

                        'company' => (string) (
                            $this->firstValue(
                                $order,
                                [
                                    'customerDetails.company',
                                    'customerDetails.company_name',
                                    'userDetails.company',
                                ]
                            ) ?? ''
                        ),
                    ],
                ];
            })
            ->filter()
            ->unique('id')
            ->values();
    }

    protected function productsFromOrders(Collection $orders): Collection
    {
        $products = [];

        foreach ($orders as $order) {
            foreach (($order->orderItems ?? collect()) as $item) {
                $detail = $item->subProductDetail ?? null;

                $productId = (string) (
                    $detail->id
                    ?? $item->sub_product_id
                    ?? $item->product_id
                    ?? ''
                );

                if ($productId === '') {
                    continue;
                }

                $title = (string) (
                    $detail->product_name
                    ?? $detail->name
                    ?? $item->product_name
                    ?? ('Product ' . $productId)
                );

                if (!isset($products[$productId])) {
                    $products[$productId] = [
                        'id' => $productId,
                        'payload' => [
                            'title' => $title,
                            'description' => strip_tags(
                                (string) ($detail->description ?? '')
                            ),

                            /*
                             * Mailchimp has no separate ecommerce Category
                             * collection. Local category/type is mapped here.
                             */
                            'type' => (string) (
                                $detail->category_name
                                ?? $detail->product_type
                                ?? $detail->category
                                ?? 'Product'
                            ),

                            'vendor' => 'Encore',

                            'image_url' => $this->absoluteUrl(
                                $detail->mockup_img_1
                                ?? $detail->image
                                ?? null
                            ),

                            'variants' => [],
                        ],
                    ];
                }

                $variant = $this->variantFromItem(
                    $item,
                    $productId,
                    $title
                );

                $products[$productId]['payload']['variants'][$variant['id']]
                    = $variant;
            }
        }

        return collect($products)
            ->map(function ($product) {
                $product['payload']['variants'] = array_values(
                    $product['payload']['variants']
                );

                if (!$product['payload']['variants']) {
                    $product['payload']['variants'][] = [
                        'id' => $product['id'] . '-default',
                        'title' => $product['payload']['title'],
                        'price' => 0,
                        'inventory_quantity' => 1,
                    ];
                }

                return $product;
            })
            ->values();
    }

    protected function mapOrder($order): ?array
    {
        $email = $this->firstValue(
            $order,
            [
                'customerDetails.email',
                'customerDetails.email_address',
                'userDetails.email',
            ]
        );

        if (!$email) {
            return null;
        }

        $customerId = (string) (
            $order->user_id
            ?? $this->firstValue(
                $order,
                [
                    'customerDetails.id',
                    'userDetails.id',
                ]
            )
            ?? md5(strtolower($email))
        );

        $lines = [];

        foreach (($order->orderItems ?? collect()) as $item) {
            $detail = $item->subProductDetail ?? null;

            $productId = (string) (
                $detail->id
                ?? $item->sub_product_id
                ?? $item->product_id
                ?? ''
            );

            if ($productId === '') {
                continue;
            }

            $title = (string) (
                $detail->product_name
                ?? $detail->name
                ?? 'Product'
            );

            $variant = $this->variantFromItem(
                $item,
                $productId,
                $title
            );

            $quantity = max(
                1,
                (int) ($item->quantity ?? 1)
            );

            $lines[] = [
                'id' => (string) (
                    $item->id
                    ?? ($productId . '-' . count($lines))
                ),
                'product_id' => $productId,
                'product_variant_id' => $variant['id'],
                'quantity' => $quantity,
                'price' => $this->unitPrice($item, $quantity),
            ];
        }

        if (!$lines) {
            return null;
        }

        $orderId = (string) (
            $order->id
            ?? $order->order_no
            ?? ''
        );

        if ($orderId === '') {
            return null;
        }

        $total = (float) (
            $order->invoice_total
            ?? $order->total
            ?? $order->sub_total
            ?? array_sum(
                array_map(
                    fn ($line) =>
                        $line['price'] *
                        $line['quantity'],
                    $lines
                )
            )
        );

        $financialStatus = 'pending';

        if ((int) ($order->payment_status ?? 0) === 1) {
            $financialStatus = 'paid';
        } elseif ((int) ($order->payment_status ?? 0) === 3) {
            $financialStatus = 'refunded';
        }

        $fulfillmentStatus = null;

        if ((int) ($order->fulfillment_status ?? 0) === 1) {
            $fulfillmentStatus = 'shipped';
        }

        return [
            'id' => $orderId,
            'payload' => [
                'customer' => [
                    'id' => $customerId,
                ],

                'currency_code' => (string) config(
                    'services.mailchimp.store.currency',
                    'USD'
                ),

                'order_total' => $total,

                'tax_total' => (float) (
                    $order->sales_tax
                    ?? 0
                ),

                'shipping_total' => (float) (
                    $order->shipping_fee
                    ?? $order->shipping
                    ?? 0
                ),

                'discount_total' => (float) (
                    $order->discount_amount
                    ?? 0
                ),

                'financial_status' => $financialStatus,
                'fulfillment_status' => $fulfillmentStatus,

                'processed_at_foreign' =>
                    optional($order->created_at)
                        ->toIso8601String(),

                'updated_at_foreign' =>
                    optional($order->updated_at)
                        ->toIso8601String(),

                'lines' => $lines,
            ],
        ];
    }

    protected function variantFromItem(
        $item,
        string $productId,
        string $title
    ): array {
        $sizeId = (string) (
            $item->size_id
            ?? optional($item->sizeDetail)->id
            ?? 'default'
        );

        $sizeName = (string) (
            optional($item->sizeDetail)->size_name
            ?? optional($item->sizeDetail)->name
            ?? 'Default'
        );

        $quantity = max(
            1,
            (int) ($item->quantity ?? 1)
        );

        return [
            'id' => $productId . '-' . $sizeId,

            'title' => $sizeName !== 'Default'
                ? ($title . ' - ' . $sizeName)
                : $title,

            'price' => $this->unitPrice(
                $item,
                $quantity
            ),

            'sku' => (string) (
                $item->sku
                ?? optional($item->subProductDetail)->sku
                ?? ($productId . '-' . $sizeId)
            ),

            'inventory_quantity' => 1,
        ];
    }

    protected function unitPrice($item, int $quantity): float
    {
        if (isset($item->unit_price)) {
            return (float) $item->unit_price;
        }

        if (isset($item->price)) {
            return (float) $item->price;
        }

        if (isset($item->total_price)) {
            return round(
                ((float) $item->total_price) /
                max(1, $quantity),
                2
            );
        }

        return 0.0;
    }

    protected function firstValue(
        $source,
        array $paths
    ) {
        foreach ($paths as $path) {
            $value = data_get($source, $path);

            if (
                $value !== null &&
                $value !== ''
            ) {
                return $value;
            }
        }

        return null;
    }

    protected function absoluteUrl(
        ?string $path
    ): ?string {
        if (!$path) {
            return null;
        }

        if (
            str_starts_with($path, 'http://') ||
            str_starts_with($path, 'https://')
        ) {
            return $path;
        }

        return url(
            '/' . ltrim($path, '/')
        );
    }
}
