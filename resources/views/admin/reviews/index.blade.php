@extends($layout ?? BaseHelper::getAdminMasterLayoutTemplate())

@section('content')
    @include('core/table::base-table')
@endsection

@push('footer')
    <div class="modal fade" id="reviewSendCouponModal" tabindex="-1" aria-labelledby="reviewSendCouponModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form id="reviewSendCouponModalForm" method="POST" action="">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title" id="reviewSendCouponModalLabel">
                            <x-core::icon name="ti ti-ticket" class="me-1" /> Customer Reward Coupon
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div id="reviewCouponExistingAlert" class="alert alert-info py-2 mb-3 d-none">
                            <strong>Already Assigned:</strong>
                            <span class="badge bg-primary ms-1" id="reviewCouponExistingBadge"></span>
                            <div class="small text-muted mt-1">Submitting again will re-send the reward coupon across all channels.</div>
                        </div>

                        <div class="mb-3 p-2 rounded border small" style="background: rgba(128, 128, 128, 0.08);">
                            <div><strong>Customer:</strong> <span id="reviewCouponCustomerName"></span></div>
                            <div><strong>Email:</strong> <span id="reviewCouponCustomerEmail"></span></div>
                            <div><strong>Phone:</strong> <span id="reviewCouponCustomerPhone"></span></div>
                            <div><strong>Product:</strong> <span id="reviewCouponProductName"></span></div>
                        </div>

                        <div class="mb-3">
                            <label for="modalReviewCouponId" class="form-label"><strong>Select Coupon:</strong></label>
                            <select name="couponId" id="modalReviewCouponId" class="form-select" required>
                                <option value="{{ env('REVIEW_COUPON_ID_10') }}" data-code="SURVEY10" selected>10% Coupon (SURVEY10)</option>
                                <option value="{{ env('REVIEW_COUPON_ID_15') }}" data-code="SURVEY15">15% Coupon (SURVEY15)</option>
                            </select>
                        </div>

                        <p class="text-muted small mb-0">
                            Registers the coupon in Smart View and dispatches it simultaneously via <strong>Email</strong>, <strong>WhatsApp</strong>, and <strong>SMS</strong>.
                        </p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary" id="reviewSendCouponSubmitBtn">
                            <x-core::icon name="ti ti-send" class="me-1" /> <span id="reviewSendCouponSubmitText">Generate &amp; Send (Email, WhatsApp &amp; SMS)</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        (function ($) {
            'use strict';

            let activeTableId = null;

            $(document).on('click', '.js-open-review-coupon-modal', function (e) {
                e.preventDefault();
                const $btn = $(this);

                activeTableId = $btn.closest('.table-wrapper').find('.table').prop('id');

                const url = $btn.attr('data-url');
                const customer = $btn.attr('data-customer') || 'Valued Customer';
                const email = $btn.attr('data-email') || '—';
                const phone = $btn.attr('data-phone') || '—';
                const product = $btn.attr('data-product') || '—';
                const existingCoupon = ($btn.attr('data-existing-coupon') || '').trim();

                $('#reviewSendCouponModalForm').attr('action', url);
                $('#reviewCouponCustomerName').text(customer);
                $('#reviewCouponCustomerEmail').text(email);
                $('#reviewCouponCustomerPhone').text(phone);
                $('#reviewCouponProductName').text(product);

                const $select = $('#modalReviewCouponId');
                if (existingCoupon === 'SURVEY15') {
                    $select.find('option[data-code="SURVEY15"]').prop('selected', true);
                } else {
                    $select.find('option[data-code="SURVEY10"]').prop('selected', true);
                }

                if (existingCoupon) {
                    $('#reviewCouponExistingBadge').text(existingCoupon);
                    $('#reviewCouponExistingAlert').removeClass('d-none');
                    $('#reviewSendCouponSubmitText').text('Re-send Reward (Email, WhatsApp & SMS)');
                } else {
                    $('#reviewCouponExistingAlert').addClass('d-none');
                    $('#reviewSendCouponSubmitText').text('Generate & Send (Email, WhatsApp & SMS)');
                }

                const modalEl = document.getElementById('reviewSendCouponModal');
                if (window.bootstrap && window.bootstrap.Modal) {
                    window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
                } else {
                    $(modalEl).modal('show');
                }
            });

            $(document).on('submit', '#reviewSendCouponModalForm', function (e) {
                e.preventDefault();

                const $form = $(this);
                const url = $form.attr('action');
                const couponId = $('#modalReviewCouponId').val();
                const $submitBtn = $('#reviewSendCouponSubmitBtn');

                if (window.Botble && typeof window.Botble.showButtonLoading === 'function') {
                    window.Botble.showButtonLoading($submitBtn);
                } else {
                    $submitBtn.prop('disabled', true);
                }

                $.ajax({
                    url: url,
                    type: 'POST',
                    dataType: 'json',
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                        'Accept': 'application/json'
                    },
                    data: {
                        couponId: couponId
                    },
                    success: function (res) {
                        const isError = res && res.error === true;
                        const message = (res && res.message) ? res.message : (isError ? 'Failed to send reward coupon.' : 'Reward coupon sent successfully.');

                        if (isError) {
                            if (window.Botble) window.Botble.showError(message);
                        } else {
                            if (window.Botble) window.Botble.showSuccess(message);

                            const modalEl = document.getElementById('reviewSendCouponModal');
                            if (window.bootstrap && window.bootstrap.Modal) {
                                window.bootstrap.Modal.getOrCreateInstance(modalEl).hide();
                            } else {
                                $(modalEl).modal('hide');
                            }

                            if (activeTableId && window.LaravelDataTables && window.LaravelDataTables[activeTableId]) {
                                window.LaravelDataTables[activeTableId].draw(false);
                            }
                        }
                    },
                    error: function (xhr) {
                        let msg = 'Failed to send reward coupon. Please check logs.';
                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            msg = xhr.responseJSON.message;
                        }
                        if (window.Botble) window.Botble.showError(msg);
                    },
                    complete: function () {
                        if (window.Botble && typeof window.Botble.hideButtonLoading === 'function') {
                            window.Botble.hideButtonLoading($submitBtn);
                        }
                        $submitBtn.prop('disabled', false);
                    }
                });
            });
        })(jQuery);
    </script>
@endpush
