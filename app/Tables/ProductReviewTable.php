<?php

namespace App\Tables;

use App\Models\ProductReview;
use Botble\Base\Facades\BaseHelper; // Botble's helper
use Botble\Base\Facades\Html;       // Use Botble's HTML helper, NOT Laravel's
use Botble\Table\Abstracts\TableAbstract;
use Botble\Table\Actions\Action;
use Botble\Table\Actions\DeleteAction;
use Botble\Table\Columns\Column;
use Botble\Table\Columns\IdColumn;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;

class ProductReviewTable extends TableAbstract
{
    protected $view = 'admin.reviews.index';

    public function setup(): void
    {
        $this->model(ProductReview::class);
        $this->displayActionsAsDropdown(false);

        $this->addActions([
            Action::make('view')
                ->icon('ti ti-eye')
                ->color('info')
                ->route('product-reviews.show')
                ->label('View Details')
                ->permission('product-reviews.index'),
            Action::make('approve')
                ->label('Approve / Unpublish')
                ->anyPermissions(['product-reviews.approve', 'product-reviews.edit'])
                ->renderUsing(function (Action $action) {
                    /** @var ProductReview $item */
                    $item = $action->getItem();
                    $isPublished = $item->status === 'published';

                    $url = route('product-reviews.approve', [
                        'product_review' => $item->id,
                        'action'         => $isPublished ? 'unpublish' : 'publish',
                    ]);
                    $btnClass = $isPublished ? 'btn-warning' : 'btn-success';
                    $iconSvg = BaseHelper::renderIcon($isPublished ? 'ti ti-eye-off' : 'ti ti-check');
                    $title = $isPublished ? 'Unpublish Review' : 'Approve & Publish Review';

                    return sprintf(
                        '<a href="%s" class="btn btn-sm btn-icon %s" data-dt-single-action data-method="POST" data-bs-toggle="tooltip" data-bs-title="%s" title="%s">%s<span class="sr-only">%s</span></a>',
                        e($url),
                        $btnClass,
                        e($title),
                        e($title),
                        $iconSvg,
                        e($title)
                    );
                }),
            Action::make('send_coupon')
                ->label('Send Coupon')
                ->anyPermissions(['product-reviews.send-coupon', 'product-reviews.edit'])
                ->renderUsing(function (Action $action) {
                    /** @var ProductReview $item */
                    $item = $action->getItem();
                    $hasContact = !empty($item->customer_email) && !empty($item->customer_phone);
                    $ticketSvg = BaseHelper::renderIcon('ti ti-ticket');

                    if (!$hasContact) {
                        return sprintf(
                            '<span class="d-inline-block" tabindex="0" data-bs-toggle="tooltip" data-bs-title="Requires customer email &amp; phone to send coupon" title="Requires customer email &amp; phone to send coupon"><button type="button" class="btn btn-sm btn-icon btn-secondary" disabled style="pointer-events: none; opacity: 0.45;">%s</button></span>',
                            $ticketSvg
                        );
                    }

                    $url = route('product-reviews.send-coupon', $item->id);
                    $existingCoupon = (string) ($item->coupon_code ?? '');
                    $btnClass = $existingCoupon !== '' ? 'btn-outline-primary' : 'btn-primary';
                    $title = $existingCoupon !== ''
                        ? "Re-send Reward Coupon ({$existingCoupon})"
                        : 'Generate & Send Coupon (Email, WhatsApp & SMS)';
                    $productName = ($item->product && $item->product->id) ? $item->product->name : 'N/A';

                    return sprintf(
                        '<button type="button" class="btn btn-sm btn-icon %s js-open-review-coupon-modal" data-url="%s" data-customer="%s" data-email="%s" data-phone="%s" data-product="%s" data-existing-coupon="%s" data-bs-toggle="tooltip" data-bs-title="%s" title="%s">%s<span class="sr-only">%s</span></button>',
                        $btnClass,
                        e($url),
                        e((string) $item->customer_name),
                        e((string) $item->customer_email),
                        e((string) $item->customer_phone),
                        e((string) $productName),
                        e($existingCoupon),
                        e($title),
                        e($title),
                        $ticketSvg,
                        e($title)
                    );
                }),
            DeleteAction::make()->route('product-reviews.destroy')
                ->permission('product-reviews.destroy')
                ->confirmation(
                    'Move this review to the trash?',
                    'The review will be hidden but can be recovered from the database.',
                    'Yes, move to trash'
                ),
        ]);
    }

    public function query(): Builder
    {
        $query = $this->model->select([
            'id',
            'product_id',
            'order_id',
            'customer_name',
            'customer_email',
            'customer_phone',
            'star',
            'comment',
            'status',
            'coupon_code',
            'created_at',
        ]);

        $query->with(['product']);

        return $this->applyScopes($query);
    }

    public function columns(): array
    {
        return [
            IdColumn::make(),
            Column::make('product_name')
                ->title('Product')
                ->alignStart()
                ->searchable(false)
                ->orderable(false),
            Column::make('customer_name')
                ->title('Customer')
                ->alignStart(),
            Column::make('star')
                ->title('Rating'),
            Column::make('comment')
                ->title('Comment')
                ->alignStart(),
            Column::make('status')
                ->title('Status'),
            Column::make('coupon_code')
                ->title('Coupon')
                ->alignCenter(),
            Column::make('created_at')
                ->title('Created At'),
        ];
    }

    public function ajax(): JsonResponse
    {
        $data = $this->table
            ->eloquent($this->query())
            ->editColumn('product_name', function (ProductReview $item) {
                if (!$item->product || !$item->product->id) {
                    return 'N/A';
                }
                // THE FIX: This now uses the correct, built-in Botble Html helper.
                return Html::link(
                    route('products.edit', $item->product->id),
                    $item->product->name
                );
            })
            ->editColumn('status', function (ProductReview $item) {
                // This uses Botble's helper to create a nice status badge.
                return BaseHelper::renderBadge($item->status);
            })
            ->editColumn('coupon_code', function (ProductReview $item) {
                if ($item->coupon_code) {
                    return '<span class="badge bg-primary">' . e($item->coupon_code) . '</span>';
                }
                return '<span class="text-muted">—</span>';
            })
            ->filter(function ($query) {
                $keyword = trim((string) $this->request()->input('search.value'));
                if ($keyword !== '') {
                    $like = '%' . $keyword . '%';
                    return $query->where(function ($subQuery) use ($like) {
                        $subQuery
                            ->where('product_reviews.id', 'LIKE', $like)
                            ->orWhere('product_reviews.customer_name', 'LIKE', $like)
                            ->orWhere('product_reviews.customer_email', 'LIKE', $like)
                            ->orWhere('product_reviews.customer_phone', 'LIKE', $like)
                            ->orWhere('product_reviews.comment', 'LIKE', $like)
                            ->orWhere('product_reviews.status', 'LIKE', $like)
                            ->orWhere('product_reviews.coupon_code', 'LIKE', $like)
                            ->orWhere('product_reviews.star', 'LIKE', $like)
                            ->orWhereHas('product', function ($productQuery) use ($like) {
                                $productQuery->where('ec_products.name', 'LIKE', $like);
                            });
                    });
                }

                return $query;
            });

        return $this->toJson($data);
    }
}