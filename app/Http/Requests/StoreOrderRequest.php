<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class StoreOrderRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        $rules = [
            'products' => 'required|array|min:1',
            'products.*.product_id' => 'required|integer|min:1',
            'products.*.quantity' => 'required|integer|min:1',
            'products.*.is_gift' => 'nullable|boolean',
            'products.*.type' => 'nullable|string|in:foc,bogo',
            'products.*.discount' => 'nullable|array',
            'products.*.discount.value' => 'required_with:products.*.discount|numeric|min:0',
            'products.*.discount.discount_type' => 'required_with:products.*.discount|string|in:percent,amount',
            'products.*.discount.start_date' => 'required_with:products.*.discount|date',
            'products.*.discount.end_date' => 'required_with:products.*.discount|date',
            'products.*._original_discount' => 'nullable|array',
            'products.*.is_coupon' => 'nullable|boolean',
            'products.*.value' => 'nullable|numeric|min:0',
            'payment_method' => 'required|string|in:cod,paytabs,tamara,tabby,tap',
            'finalPrice' => 'required|numeric|gt:0',
            'totalPrice' => 'required|numeric|gt:0',
            'shippingPrice' => 'nullable|numeric|min:0',
            'servicePrice' => 'nullable|numeric|min:0',
            'codPrice' => 'nullable|numeric|min:0',
        ];

        if (!$this->input('customer_id')) {
            $rules = array_merge($rules, [
                'billingAddress.first_name' => 'required|string|max:255',
                'billingAddress.last_name'  => 'required|string|max:255',
                'billingAddress.email'      => 'required|string|max:255',
                'billingAddress.mobile'     => 'required|numeric',
                'billingAddress.area'       => 'required|string',
                'billingAddress.building'   => 'required|string',
                'billingAddress.emirates'   => 'required|string',
            ]);
        }

        return $rules;
    }

    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            $products = $this->input('products');
            if (!is_array($products) || empty($products)) {
                return;
            }

            $hasPaidProduct = false;

            foreach ($products as $idx => $item) {
                if (!is_array($item)) {
                    $validator->errors()->add("products.$idx", 'Invalid product payload.');
                    continue;
                }

                $isGift = isset($item['is_gift']) && filter_var($item['is_gift'], FILTER_VALIDATE_BOOLEAN);
                $type = $item['type'] ?? null;
                $hasDiscount = array_key_exists('discount', $item) && $item['discount'] !== null;
                $hasOriginalDiscount = array_key_exists('_original_discount', $item) && $item['_original_discount'] !== null;
                $isCoupon = isset($item['is_coupon']) && filter_var($item['is_coupon'], FILTER_VALIDATE_BOOLEAN);

                if (!$isGift) {
                    $hasPaidProduct = true;
                }

                // Every free gift must explicitly declare type ('foc' or 'bogo'), and vice versa
                if ($isGift && !in_array($type, ['foc', 'bogo'], true)) {
                    $validator->errors()->add("products.$idx.type", 'Invalid gift type.');
                }
                if (in_array($type, ['foc', 'bogo'], true) && !$isGift) {
                    $validator->errors()->add("products.$idx.is_gift", 'Promotion gift item must be marked as a gift.');
                }

                // Free gifts cannot carry discounts or coupons
                if ($isGift && ($hasDiscount || $isCoupon)) {
                    $validator->errors()->add("products.$idx", 'Free gift items cannot include discounts or coupons.');
                }

                // A single line item cannot claim both active discount and BOGO-overridden discount
                if ($hasDiscount && $hasOriginalDiscount) {
                    $validator->errors()->add("products.$idx.discount", 'Cannot apply both sale discount and BOGO offer on the same item.');
                }

                // Coupons cannot stack with sale discounts or BOGO-overridden discounts
                if ($isCoupon && ($hasDiscount || $hasOriginalDiscount)) {
                    $validator->errors()->add("products.$idx.is_coupon", 'Coupons cannot be combined with product discounts or BOGO offers.');
                }
            }

            if (!$hasPaidProduct) {
                $validator->errors()->add('products', 'Order must contain at least one paid product.');
            }
        });
    }

    /**
     * Handle a failed validation attempt for API.
     *
     * @param  \Illuminate\Contracts\Validation\Validator  $validator
     * @return void
     *
     * @throws \Illuminate\Http\Exceptions\HttpResponseException
     */
    protected function failedValidation(Validator $validator)
    {
        $errors = $validator->errors()->toArray();
        throw new HttpResponseException(
            response()->json(array_merge(['message' => $validator->errors()->first()], $errors), 422)
        );
    }
}
