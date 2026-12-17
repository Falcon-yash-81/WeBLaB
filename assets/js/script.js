/**
 * Jyothy Institute of Technology, Bengaluru - Role-Based College ERP Portal
 * Client-side Validations, Dynamic Calculations, jQuery Interactions & AJAX Handlers
 */

(function ($) {
    'use strict';

    const EMAIL_REGEX = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
    const MOBILE_REGEX = /^[6-9]\d{9}$/;
    const NAME_REGEX = /^[a-zA-Z\s.'-]{3,120}$/;

    function getBasePath() {
        return $('meta[name="app-base"]').attr('content') || '';
    }

    function getCsrfToken() {
        return $('meta[name="csrf-token"]').attr('content') || '';
    }

    function escapeHtml(str) {
        if (str === null || str === undefined) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function formatINR(amount) {
        const num = Number(amount) || 0;
        const absVal = Math.abs(num).toFixed(2);
        const parts = absVal.split('.');
        let intPart = parts[0];
        if (intPart.length > 3) {
            const lastThree = intPart.slice(-3);
            const rest = intPart.slice(0, -3).replace(/\B(?=(\d{2})+(?!\d))/g, ',');
            intPart = rest + ',' + lastThree;
        }
        return (num < 0 ? '-' : '') + '₹' + intPart + '.' + parts[1];
    }

    function statusBadgeHtml(status) {
        const s = String(status || '').toLowerCase();
        let cls = 'badge-neutral';
        if (['approved', 'success', 'verified', 'completed', 'paid', 'active', 'pass', 'results published'].includes(s)) cls = 'badge-success';
        else if (['pending', 'under review', 'partial', 'scheduled', 'ongoing', 'results pending'].includes(s)) cls = 'badge-warning';
        else if (['rejected', 'failed', 'cancelled', 'inactive', 'fail', 'absent'].includes(s)) cls = 'badge-danger';
        return `<span class="status-badge ${cls}">${escapeHtml(status)}</span>`;
    }

    function showToast(type, message) {
        const colorMap = { success: 'text-bg-success', error: 'text-bg-danger', danger: 'text-bg-danger', warning: 'text-bg-warning', info: 'text-bg-primary' };
        const iconMap = { success: 'bi-check-circle-fill', error: 'bi-exclamation-octagon-fill', danger: 'bi-exclamation-octagon-fill', warning: 'bi-exclamation-triangle-fill', info: 'bi-info-circle-fill' };
        const bgClass = colorMap[type] || 'text-bg-primary';
        const iconClass = iconMap[type] || 'bi-info-circle-fill';

        const $toast = $(`
            <div class="toast align-items-center ${bgClass} border-0 shadow" role="alert" aria-live="assertive" aria-atomic="true">
                <div class="d-flex">
                    <div class="toast-body d-flex align-items-center gap-2">
                        <i class="bi ${iconClass}"></i>
                        <span>${escapeHtml(message)}</span>
                    </div>
                    <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
                </div>
            </div>
        `);

        $('#portalToastContainer').append($toast);
        const toastInstance = new bootstrap.Toast($toast[0], { delay: 4500 });
        toastInstance.show();
        $toast.on('hidden.bs.toast', function () { $(this).remove(); });
    }

    function showInlineAlert($el, type, message) {
        const alertClass = type === 'success' ? 'alert-success' : (type === 'warning' ? 'alert-warning' : 'alert-danger');
        $el.removeClass('d-none alert-success alert-danger alert-warning alert-info').addClass(alertClass).html(escapeHtml(message));
    }

    function showConfirmModal(options) {
        const modalEl = document.getElementById('confirmActionModal');
        if (!modalEl) {
            if (window.confirm(options.message)) options.onConfirm();
            return;
        }
        $('#confirmModalTitle').html(`<i class="bi ${options.icon || 'bi-question-circle-fill text-primary'}"></i> ${escapeHtml(options.title || 'Confirm Action')}`);
        $('#confirmModalBody').html(options.html || escapeHtml(options.message || 'Are you sure?'));
        const $btn = $('#confirmModalProceedBtn');
        $btn.text(options.confirmText || 'Confirm')
            .removeClass('btn-primary btn-danger btn-success btn-warning')
            .addClass(options.confirmClass || 'btn-primary');

        const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
        $btn.off('click').on('click', function () {
            const extraInput = $('#confirmModalRemarks').val();
            modal.hide();
            if (typeof options.onConfirm === 'function') options.onConfirm(extraInput);
        });
        modal.show();
    }

    function setFieldValidity($field, isValid) {
        $field.toggleClass('is-valid', !!isValid).toggleClass('is-invalid', !isValid);
        return !!isValid;
    }

    function validateScore(scoreType, rawVal) {
        const val = parseFloat(rawVal);
        if (Number.isNaN(val)) return false;
        return scoreType === 'CGPA' ? (val >= 4.0 && val <= 10.0) : (val >= 35.0 && val <= 100.0);
    }

    function isValidDob(dobStr) {
        if (!dobStr) return false;
        const dob = new Date(dobStr + 'T00:00:00');
        if (Number.isNaN(dob.getTime())) return false;
        const today = new Date();
        let age = today.getFullYear() - dob.getFullYear();
        const m = today.getMonth() - dob.getMonth();
        if (m < 0 || (m === 0 && today.getDate() < dob.getDate())) age--;
        return age >= 15 && age <= 60;
    }

    $(document).ready(function () {
        const base = getBasePath();

        // Sidebar drawer & logout confirmation
        $('#sidebarToggleBtn').on('click', function () {
            $('#portalSidebar').toggleClass('open');
            $('#sidebarBackdrop').toggleClass('show');
        });
        $('#sidebarBackdrop').on('click', function () {
            $('#portalSidebar').removeClass('open');
            $('#sidebarBackdrop').removeClass('show');
        });
        $(document).on('click', '.js-confirm-logout', function (e) {
            e.preventDefault();
            const href = $(this).attr('href');
            showConfirmModal({
                title: 'Logout from Portal',
                message: 'Are you sure you want to securely end your current session?',
                confirmText: 'Yes, Logout',
                confirmClass: 'btn-danger',
                icon: 'bi-box-arrow-right text-danger',
                onConfirm: function () { window.location.href = href; }
            });
        });
        $(document).on('click', '.js-toggle-section', function () {
            $($(this).data('target')).slideToggle(200);
        });

        // ==================================================================
        // PUBLIC PORTAL: Admission Form & Status Checker
        // ==================================================================
        $('#score_type').on('change', function () {
            const type = $(this).val();
            const $input = $('#percentage_cgpa');
            if (type === 'CGPA') {
                $input.attr({ placeholder: 'e.g., 9.15', min: '4.0', max: '10.0' });
                $('#scoreFeedback').text('Enter a valid CGPA between 4.00 and 10.00.');
            } else {
                $input.attr({ placeholder: 'e.g., 88.50', min: '35.0', max: '100.0' });
                $('#scoreFeedback').text('Enter a valid Percentage between 35.00 and 100.00.');
            }
        });

        $('#admissionForm').on('submit', function (e) {
            e.preventDefault();
            const $form = $(this);
            const $alert = $('#admissionFormAlert');
            $alert.addClass('d-none');

            let valid = true;
            valid &= setFieldValidity($('#student_name'), NAME_REGEX.test($('#student_name').val().trim()));
            valid &= setFieldValidity($('#dob'), isValidDob($('#dob').val()));
            valid &= setFieldValidity($('#gender'), $('#gender').val() !== '');
            valid &= setFieldValidity($('#email'), EMAIL_REGEX.test($('#email').val().trim()));
            valid &= setFieldValidity($('#mobile'), MOBILE_REGEX.test($('#mobile').val().trim()));
            valid &= setFieldValidity($('#address'), $('#address').val().trim().length >= 10);
            valid &= setFieldValidity($('#qualifying_exam'), $('#qualifying_exam').val() !== '');
            valid &= setFieldValidity($('#percentage_cgpa'), validateScore($('#score_type').val(), $('#percentage_cgpa').val()));
            valid &= setFieldValidity($('#course_id'), $('#course_id').val() !== '');
            valid &= setFieldValidity($('#study_mode'), $('#study_mode').val() !== '');

            if (!valid) {
                showInlineAlert($alert, 'error', 'Please correct the highlighted fields before submitting.');
                return;
            }

            const $btn = $('#admissionSubmitBtn');
            const origHtml = $btn.html();
            $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Submitting...');

            $.ajax({
                url: $form.attr('action'),
                method: 'POST',
                data: $form.serialize(),
                dataType: 'json',
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .done(function (res) {
                if (res.success && res.data && res.data.admission) {
                    const a = res.data.admission;
                    const unit = a.score_type === 'CGPA' ? 'CGPA' : '%';
                    $('#admissionSummaryContent').html(`
                        <div class="row g-3">
                            <div class="col-md-4">
                                <div class="kv-item"><div class="kv-label">Application Reference No</div><div class="kv-value mono text-primary">${escapeHtml(a.application_number)}</div></div>
                                <div class="kv-item"><div class="kv-label">Admission Status</div><div class="kv-value">${statusBadgeHtml(a.admission_status)}</div></div>
                            </div>
                            <div class="col-md-4">
                                <div class="kv-item"><div class="kv-label">Applicant Name</div><div class="kv-value">${escapeHtml(a.applicant_name)}</div></div>
                                <div class="kv-item"><div class="kv-label">Email &amp; Mobile</div><div class="kv-value">${escapeHtml(a.applicant_email)} &bull; ${escapeHtml(a.applicant_mobile)}</div></div>
                            </div>
                            <div class="col-md-4">
                                <div class="kv-item"><div class="kv-label">Selected Course</div><div class="kv-value">${escapeHtml(a.course)} (${escapeHtml(a.study_mode)})</div></div>
                                <div class="kv-item"><div class="kv-label">Academic Details</div><div class="kv-value">${escapeHtml(a.qualifying_exam)} — ${escapeHtml(a.percentage_cgpa)} ${unit}</div></div>
                            </div>
                        </div>
                        <div class="alert alert-info erp-alert mt-3 mb-0 small">
                            <i class="bi bi-info-circle-fill me-1"></i>
                            Save your Application Number <strong class="mono">${escapeHtml(a.application_number)}</strong>.
                            The College Administrator will review your application; once approved, your Register Number and Student Portal credentials will be generated.
                        </div>
                    `);
                    $('#admissionSummaryWrapper').removeClass('d-none');
                    $form[0].reset();
                    $form.find('.is-valid, .is-invalid').removeClass('is-valid is-invalid');
                    showToast('success', res.message);
                    $('html, body').animate({ scrollTop: $('#admissionSummaryWrapper').offset().top - 80 }, 350);
                } else {
                    showInlineAlert($alert, 'error', res.message || 'Unable to submit application.');
                }
            })
            .fail(function (xhr) {
                const msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Server error while submitting application.';
                showInlineAlert($alert, 'error', msg);
                showToast('error', msg);
            })
            .always(function () { $btn.prop('disabled', false).html(origHtml); });
        });

        $('#publicStatusCheckForm').on('submit', function (e) {
            e.preventDefault();
            const $form = $(this);
            const $alert = $('#publicStatusAlert');
            $alert.addClass('d-none');
            $('#publicStatusResultBox').addClass('d-none');

            $.ajax({
                url: $form.attr('action'),
                method: 'POST',
                data: $form.serialize(),
                dataType: 'json',
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .done(function (res) {
                if (res.success && res.data && res.data.application) {
                    const a = res.data.application;
                    const regHtml = a.register_number ? `<div class="kv-item"><div class="kv-label">Assigned Register Number</div><div class="kv-value mono text-success">${escapeHtml(a.register_number)}</div></div>` : '';
                    const remHtml = a.admin_remarks ? `<div class="kv-item"><div class="kv-label">Administrator Remarks</div><div class="kv-value">${escapeHtml(a.admin_remarks)}</div></div>` : '';
                    $('#publicStatusResultContent').html(`
                        <div class="d-flex justify-content-between align-items-center pb-3 mb-3 border-bottom">
                            <div>
                                <div class="small text-muted">Application Reference No</div>
                                <div class="h5 mono fw-bold text-primary mb-0">${escapeHtml(a.application_number)}</div>
                            </div>
                            ${statusBadgeHtml(a.admission_status)}
                        </div>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="kv-item"><div class="kv-label">Applicant Name</div><div class="kv-value">${escapeHtml(a.applicant_name)}</div></div>
                                <div class="kv-item"><div class="kv-label">Applied Course</div><div class="kv-value">${escapeHtml(a.course)} (${escapeHtml(a.study_mode)})</div></div>
                                ${regHtml}
                            </div>
                            <div class="col-md-6">
                                <div class="kv-item"><div class="kv-label">Application Date</div><div class="kv-value">${escapeHtml(a.formatted_date)}</div></div>
                                <div class="kv-item"><div class="kv-label">Qualifying Score</div><div class="kv-value">${escapeHtml(a.qualifying_exam)} (${escapeHtml(a.percentage_cgpa)} ${a.score_type === 'CGPA' ? 'CGPA' : '%'})</div></div>
                                ${remHtml}
                            </div>
                        </div>
                    `);
                    $('#publicStatusResultBox').removeClass('d-none');
                }
            })
            .fail(function (xhr) {
                const msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Unable to locate matching application.';
                showInlineAlert($alert, 'error', msg);
            });
        });

        // ==================================================================
        // STUDENT PORTAL: Fees, Leaves, Profile & Status Modals
        // ==================================================================
        const $feeForm = $('#feePaymentForm');
        if ($feeForm.length) {
            const getPendingFee = () => parseFloat($feeForm.attr('data-pending-fee')) || 0;

            function updateDynamicFeeCalc() {
                const pending = getPendingFee();
                const raw = $('#payment_amount').val();
                const entered = parseFloat(raw);
                const $err = $('#paymentAmountError');
                const $amtInput = $('#payment_amount');

                if (raw === '' || Number.isNaN(entered)) {
                    $('#calcEnteredAmount').text(formatINR(0));
                    $('#calcRemainingBalance').text(formatINR(pending));
                    $err.addClass('d-none').text('');
                    $amtInput.removeClass('is-invalid is-valid');
                    return false;
                }
                if (entered <= 0) {
                    $('#calcEnteredAmount').text(formatINR(0));
                    $('#calcRemainingBalance').text(formatINR(pending));
                    $err.removeClass('d-none').text('Payment amount must be greater than ₹0.00.');
                    $amtInput.addClass('is-invalid').removeClass('is-valid');
                    return false;
                }
                if (entered > pending + 0.001) {
                    $('#calcEnteredAmount').text(formatINR(entered));
                    $('#calcRemainingBalance').text(formatINR(0));
                    $err.removeClass('d-none').text(`Amount cannot exceed payable balance (${formatINR(pending)}).`);
                    $amtInput.addClass('is-invalid').removeClass('is-valid');
                    return false;
                }

                $('#calcEnteredAmount').text(formatINR(entered));
                $('#calcRemainingBalance').text(formatINR(Math.max(0, pending - entered)));
                $err.addClass('d-none').text('');
                $amtInput.removeClass('is-invalid').addClass('is-valid');
                return true;
            }

            $('#payment_amount').on('input change', updateDynamicFeeCalc);
            $('.js-quick-amount').on('click', function () {
                const ratio = parseFloat($(this).data('ratio')) || 1;
                $('#payment_amount').val((getPendingFee() * ratio).toFixed(2)).trigger('input');
            });

            $feeForm.on('submit', function (e) {
                e.preventDefault();
                const $alert = $('#paymentFormAlert');
                $alert.addClass('d-none');
                if (!updateDynamicFeeCalc()) {
                    showInlineAlert($alert, 'error', 'Please enter a valid payment amount within your payable balance.');
                    return;
                }

                const amountVal = parseFloat($('#payment_amount').val());
                const methodVal = $('input[name="payment_method"]:checked').val();

                showConfirmModal({
                    title: 'Confirm Simulated Fee Payment',
                    html: `Submit simulated payment of <strong>${escapeHtml(formatINR(amountVal))}</strong> via <strong>${escapeHtml(methodVal)}</strong>? It will enter <em>Pending Verification</em> until approved by the Accounts Administrator.`,
                    confirmText: 'Submit Payment',
                    confirmClass: 'btn-success',
                    icon: 'bi-shield-check text-success',
                    onConfirm: function () {
                        const $btn = $('#paySubmitBtn');
                        const origHtml = $btn.html();
                        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Processing...');

                        $.ajax({
                            url: $feeForm.attr('action'),
                            method: 'POST',
                            data: $feeForm.serialize(),
                            dataType: 'json',
                            headers: { 'X-Requested-With': 'XMLHttpRequest' }
                        })
                        .done(function (res) {
                            if (res.success && res.data && res.data.receipt) {
                                const r = res.data.receipt;
                                const s = res.data.summary;
                                $('#feeTotalDisplay').text(s.formatted_total_fee);
                                $('#feePaidDisplay').text(s.formatted_amount_paid);
                                $('#feePendingVerifyDisplay').text(s.formatted_pending_verify);
                                $('#feePendingDisplay').text(s.formatted_available_to_pay)
                                    .toggleClass('text-danger', s.available_to_pay > 0)
                                    .toggleClass('text-success', s.available_to_pay <= 0);
                                $('#feeCountDisplay').text(`${s.payment_count} payment record(s)`);
                                $('#feeBalanceNote').text(`Total Pending: ${s.formatted_pending_fee}`);

                                $feeForm.attr('data-pending-fee', s.available_to_pay);
                                $('#calcCurrentPending').text(s.formatted_available_to_pay);
                                $('#payment_amount').attr('max', s.available_to_pay).val('');
                                $('#payment_remarks').val('');
                                updateDynamicFeeCalc();

                                $('#rcptStatusBadge').text(`${r.verification_status} Verification`);
                                $('#rcptNumber').text(r.receipt_number);
                                $('#rcptTxnId').text(r.transaction_id);
                                $('#rcptStudentName').text(r.student_name);
                                $('#rcptRegisterNo').text(r.register_number);
                                $('#rcptCourse').text(r.course);
                                $('#rcptDate').text(r.formatted_date);
                                $('#rcptMethod').text(r.payment_method);
                                $('#rcptVerifyText').text(r.verification_status);
                                $('#rcptPrevBalance').text(r.formatted_prev_balance);
                                $('#rcptAmountPaid').text(r.formatted_amount);
                                $('#rcptRemBalance').text(r.formatted_rem_balance);
                                $('#rcptOpenDedicatedLink').attr('href', `receipt.php?id=${r.payment_id}`);
                                $('#paymentReceiptWrapper').removeClass('d-none');

                                $('#noPaymentsRow').remove();
                                $('#feeHistoryTable tbody').prepend(`
                                    <tr>
                                        <td class="mono small fw-semibold">${escapeHtml(r.transaction_id)}</td>
                                        <td class="small">${escapeHtml(r.formatted_short_date)}</td>
                                        <td class="small">${escapeHtml(r.payment_method)}</td>
                                        <td class="fw-semibold text-success">${escapeHtml(r.formatted_amount)}</td>
                                        <td>${statusBadgeHtml(r.verification_status)}</td>
                                        <td>
                                            <div class="d-flex gap-1">
                                                <button type="button" class="btn btn-sm btn-outline-primary js-view-receipt" data-payment-id="${Number(r.payment_id)}"><i class="bi bi-eye"></i></button>
                                                <a href="receipt.php?id=${Number(r.payment_id)}" target="_blank" class="btn btn-sm btn-outline-secondary"><i class="bi bi-printer"></i></a>
                                            </div>
                                        </td>
                                    </tr>
                                `);

                                if (s.available_to_pay <= 0) {
                                    $feeForm.replaceWith('<div class="alert alert-success erp-alert mb-0"><i class="bi bi-patch-check-fill me-2"></i>Remaining fee is covered by payments awaiting verification.</div>');
                                }
                                showToast('success', res.message);
                            }
                        })
                        .fail(function (xhr) {
                            const msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Unable to process payment.';
                            showInlineAlert($alert, 'error', msg);
                            showToast('error', msg);
                        })
                        .always(function () { $btn.prop('disabled', false).html(origHtml); });
                    }
                });
            });
        }

        // Student Leave Application
        function updateLeaveDuration() {
            const start = $('#start_date').val();
            const end = $('#end_date').val();
            const $disp = $('#leaveDurationDisplay');
            if (start) $('#end_date').attr('min', start);
            if (!start || !end) { $disp.text('—'); return true; }
            const sDt = new Date(start + 'T00:00:00');
            const eDt = new Date(end + 'T00:00:00');
            if (eDt < sDt) {
                $disp.text('Invalid date range').addClass('text-danger').removeClass('text-primary');
                setFieldValidity($('#end_date'), false);
                return false;
            }
            const diffDays = Math.round((eDt - sDt) / (1000 * 60 * 60 * 24)) + 1;
            $disp.text(`${diffDays} day(s)`).removeClass('text-danger').addClass('text-primary');
            setFieldValidity($('#end_date'), true);
            return true;
        }
        $('#start_date, #end_date').on('change input', updateLeaveDuration);

        $('#leaveApplicationForm').on('submit', function (e) {
            e.preventDefault();
            const $form = $(this);
            const $alert = $('#leaveFormAlert');
            $alert.addClass('d-none');

            let valid = true;
            valid &= setFieldValidity($('#leave_type'), $('#leave_type').val() !== '');
            valid &= setFieldValidity($('#start_date'), $('#start_date').val() !== '');
            valid &= setFieldValidity($('#end_date'), $('#end_date').val() !== '') && updateLeaveDuration();
            valid &= setFieldValidity($('#leave_reason'), $('#leave_reason').val().trim().length >= 10);
            if (!valid) { showInlineAlert($alert, 'error', 'Please verify all leave fields and date range.'); return; }

            const $btn = $('#leaveSubmitBtn');
            const origHtml = $btn.html();
            $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Submitting...');

            $.ajax({
                url: $form.attr('action'),
                method: 'POST',
                data: $form.serialize(),
                dataType: 'json',
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .done(function (res) {
                if (res.success && res.data && res.data.leave) {
                    const lv = res.data.leave;
                    $('#noLeavesRow').remove();
                    $('#leaveHistoryTable tbody').prepend(`
                        <tr data-leave-row="${Number(lv.leave_id)}">
                            <td class="mono small fw-semibold">${escapeHtml(lv.leave_reference_number)}</td>
                            <td><div class="fw-semibold small">${escapeHtml(lv.leave_type)}</div><div class="text-muted text-truncate" style="max-width:190px;font-size:0.78rem;">${escapeHtml(lv.reason)}</div></td>
                            <td class="small">${escapeHtml(lv.formatted_start)} – ${escapeHtml(lv.formatted_end)}<div><span class="badge bg-light text-dark border">${Number(lv.total_days)}d</span></div></td>
                            <td>${statusBadgeHtml(lv.status)}</td>
                            <td>
                                <div class="d-flex gap-1">
                                    <button type="button" class="btn btn-sm btn-outline-primary js-view-leave" data-leave-id="${Number(lv.leave_id)}"><i class="bi bi-eye"></i></button>
                                    <button type="button" class="btn btn-sm btn-outline-danger js-delete-leave" data-leave-id="${Number(lv.leave_id)}" data-leave-ref="${escapeHtml(lv.leave_reference_number)}"><i class="bi bi-trash"></i></button>
                                </div>
                            </td>
                        </tr>
                    `);
                    $('#leaveTotalBadge').text(`${$('#leaveHistoryTable tbody tr').length} Request(s)`);
                    $form[0].reset();
                    $('#leaveDurationDisplay').text('—');
                    $form.find('.is-valid, .is-invalid').removeClass('is-valid is-invalid');
                    showToast('success', res.message);
                }
            })
            .fail(function (xhr) {
                const msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Unable to submit leave.';
                showInlineAlert($alert, 'error', msg);
            })
            .always(function () { $btn.prop('disabled', false).html(origHtml); });
        });

        $(document).on('click', '.js-delete-leave', function () {
            const leaveId = $(this).data('leave-id');
            const leaveRef = $(this).data('leave-ref');
            showConfirmModal({
                title: 'Withdraw Leave Request',
                html: `Withdraw pending leave request <strong class="mono">${escapeHtml(leaveRef)}</strong>?`,
                confirmText: 'Withdraw',
                confirmClass: 'btn-danger',
                icon: 'bi-trash text-danger',
                onConfirm: function () {
                    $.ajax({
                        url: base + 'actions/student-leave.php',
                        method: 'POST',
                        data: { action: 'delete', leave_id: leaveId, csrf_token: getCsrfToken() },
                        dataType: 'json',
                        headers: { 'X-Requested-With': 'XMLHttpRequest' }
                    })
                    .done(function (res) {
                        if (res.success) {
                            $(`tr[data-leave-row="${leaveId}"]`).fadeOut(200, function () {
                                $(this).remove();
                                $('#leaveTotalBadge').text(`${$('#leaveHistoryTable tbody tr').length} Request(s)`);
                            });
                            showToast('success', res.message);
                        }
                    })
                    .fail(function (xhr) {
                        showToast('error', (xhr.responseJSON && xhr.responseJSON.message) || 'Error deleting leave.');
                    });
                }
            });
        });

        // Student Profile
        $('#toggleEditProfileBtn').on('click', function () { $('#profileEditSection').toggleClass('d-none'); });
        $('#cancelEditProfileBtn').on('click', function () { $('#profileEditSection').addClass('d-none'); });
        $('#profileUpdateForm').on('submit', function (e) {
            e.preventDefault();
            const $form = $(this);
            const $alert = $('#profileAlert');
            $alert.addClass('d-none');
            let valid = true;
            valid &= setFieldValidity($('#prof_student_name'), NAME_REGEX.test($('#prof_student_name').val().trim()));
            valid &= setFieldValidity($('#prof_dob'), isValidDob($('#prof_dob').val()));
            valid &= setFieldValidity($('#prof_email'), EMAIL_REGEX.test($('#prof_email').val().trim()));
            valid &= setFieldValidity($('#prof_mobile'), MOBILE_REGEX.test($('#prof_mobile').val().trim()));
            valid &= setFieldValidity($('#prof_address'), $('#prof_address').val().trim().length >= 10);
            valid &= setFieldValidity($('#prof_qualifying_exam'), $('#prof_qualifying_exam').val().trim().length >= 2);
            valid &= setFieldValidity($('#prof_percentage_cgpa'), validateScore($('#prof_score_type').val(), $('#prof_percentage_cgpa').val()));
            if (!valid) { showInlineAlert($alert, 'error', 'Please fix highlighted profile fields.'); return; }

            $.ajax({
                url: $form.attr('action'),
                method: 'POST',
                data: $form.serialize(),
                dataType: 'json',
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .done(function (res) {
                if (res.success && res.data && res.data.student) {
                    const st = res.data.student;
                    $('#viewStudentName').text(st.student_name);
                    $('#viewDob').text(st.formatted_dob);
                    $('#viewGender').text(st.gender);
                    $('#viewEmail').text(st.email);
                    $('#viewMobile').text(st.mobile);
                    $('#viewAddress').html(escapeHtml(st.address).replace(/\n/g, '<br>'));
                    $('#viewQualifyingExam').text(st.qualifying_exam);
                    $('#viewScore').text(`${st.percentage_cgpa} ${st.score_type === 'CGPA' ? 'CGPA' : '%'}`);
                    $('#viewStudyMode').text(st.study_mode);
                    $('.student-pill-name, .sidebar-student-name').text(st.student_name);
                    $('#profileEditSection').addClass('d-none');
                    showInlineAlert($alert, 'success', res.message);
                    showToast('success', res.message);
                }
            })
            .fail(function (xhr) {
                showInlineAlert($alert, 'error', (xhr.responseJSON && xhr.responseJSON.message) || 'Profile update failed.');
            });
        });

        // Student Status Tabs, Filters & AJAX Detail Modals
        $('#statusTabs .nav-link').on('click', function () {
            const target = $(this).data('tab-target');
            $('#statusTabs .nav-link').removeClass('active');
            $(this).addClass('active');
            if (target === 'all') $('.status-panel').fadeIn(150);
            else { $('.status-panel').hide(); $(`.status-panel[data-panel="${target}"]`).fadeIn(150); }
        });

        function applyStatusTableFilters() {
            const q = ($('#statusSearchInput').val() || '').toLowerCase().trim();
            const f = ($('#statusFilterSelect').val() || '').toLowerCase();
            $('.status-searchable-table tbody tr').each(function () {
                const $row = $(this);
                if ($row.find('td').length <= 1) return;
                const textMatch = q === '' || $row.text().toLowerCase().includes(q);
                const st = ($row.data('status') || '').toString().toLowerCase();
                let stMatch = true;
                if (f === 'approved') stMatch = ['approved', 'verified', 'success'].includes(st);
                else if (f === 'pending') stMatch = ['pending', 'under review'].includes(st);
                else if (f === 'rejected') stMatch = ['rejected', 'failed'].includes(st);
                $row.toggle(textMatch && stMatch);
            });
        }
        $('#statusSearchInput').on('keyup input', applyStatusTableFilters);
        $('#statusFilterSelect').on('change', applyStatusTableFilters);
        $('#refreshStatusBtn').on('click', function () { window.location.reload(); });

        $(document).on('click', '.js-view-admission', function () {
            const id = $(this).data('admission-id');
            const modal = bootstrap.Modal.getOrCreateInstance(document.getElementById('recordDetailModal'));
            $('#recordDetailModalTitle').html('<i class="bi bi-file-earmark-check text-primary me-2"></i>Admission Summary');
            $('#recordDetailModalBody').html('<div class="text-center py-4 text-muted">Loading...</div>');
            $('#recordDetailModalFooter').html('<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>');
            modal.show();
            $.getJSON(base + 'actions/student-fetch.php', { type: 'admission', id: id }).done(function (res) {
                const a = res.data.admission;
                $('#recordDetailModalBody').html(`
                    <div class="d-flex justify-content-between align-items-center pb-2 mb-3 border-bottom">
                        <span class="h5 mono fw-bold text-primary mb-0">${escapeHtml(a.application_number)}</span>
                        ${statusBadgeHtml(a.admission_status)}
                    </div>
                    <div class="row g-2 small">
                        <div class="col-6"><strong>Name:</strong> ${escapeHtml(a.student_name)}</div>
                        <div class="col-6"><strong>Register No:</strong> <span class="mono">${escapeHtml(a.register_number)}</span></div>
                        <div class="col-6"><strong>Course:</strong> ${escapeHtml(a.course)}</div>
                        <div class="col-6"><strong>Study Mode:</strong> ${escapeHtml(a.study_mode)}</div>
                        <div class="col-6"><strong>Applied On:</strong> ${escapeHtml(a.formatted_date)}</div>
                        <div class="col-6"><strong>Score:</strong> ${escapeHtml(a.percentage_cgpa)} (${escapeHtml(a.score_type)})</div>
                    </div>
                `);
            });
        });

        $(document).on('click', '.js-view-receipt', function () {
            const id = $(this).data('payment-id');
            const modal = bootstrap.Modal.getOrCreateInstance(document.getElementById('recordDetailModal'));
            $('#recordDetailModalTitle').html('<i class="bi bi-receipt text-success me-2"></i>Fee Payment Receipt');
            $('#recordDetailModalBody').html('<div class="text-center py-4 text-muted">Loading...</div>');
            $('#recordDetailModalFooter').html('<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>');
            modal.show();
            $.getJSON(base + 'actions/student-fetch.php', { type: 'payment', id: id }).done(function (res) {
                const p = res.data.payment;
                $('#recordDetailModalBody').html(`
                    <div class="receipt-sheet">
                        <div class="d-flex justify-content-between pb-2 mb-3 border-bottom">
                            <div><strong>${escapeHtml(p.institution_name)}</strong><div class="small text-muted">${escapeHtml(p.receipt_number)}</div></div>
                            <div>${statusBadgeHtml(p.verification_status)}</div>
                        </div>
                        <div class="row g-2 small mb-3">
                            <div class="col-6"><strong>Transaction:</strong> <span class="mono">${escapeHtml(p.transaction_id)}</span></div>
                            <div class="col-6"><strong>Date:</strong> ${escapeHtml(p.formatted_date)}</div>
                            <div class="col-6"><strong>Method:</strong> ${escapeHtml(p.payment_method)}</div>
                            <div class="col-6"><strong>Amount:</strong> <span class="text-success fw-bold">${escapeHtml(p.formatted_amount)}</span></div>
                        </div>
                    </div>
                `);
                $('#recordDetailModalFooter').html(`<a href="${base}student/receipt.php?id=${Number(p.payment_id)}" target="_blank" class="btn btn-primary">Printable Receipt</a><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>`);
            });
        });

        $(document).on('click', '.js-view-leave', function () {
            const id = $(this).data('leave-id');
            const modal = bootstrap.Modal.getOrCreateInstance(document.getElementById('recordDetailModal'));
            $('#recordDetailModalTitle').html('<i class="bi bi-calendar2-week text-warning me-2"></i>Leave Details');
            $('#recordDetailModalBody').html('<div class="text-center py-4 text-muted">Loading...</div>');
            $('#recordDetailModalFooter').html('<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>');
            modal.show();
            $.getJSON(base + 'actions/student-fetch.php', { type: 'leave', id: id }).done(function (res) {
                const l = res.data.leave;
                const rem = l.admin_remarks ? `<div class="mt-2 p-2 rounded bg-primary-subtle small"><strong>Admin Remarks:</strong> ${escapeHtml(l.admin_remarks)}</div>` : '';
                $('#recordDetailModalBody').html(`
                    <div class="d-flex justify-content-between pb-2 mb-3 border-bottom">
                        <span class="h5 mono text-primary mb-0">${escapeHtml(l.leave_reference_number)}</span>
                        ${statusBadgeHtml(l.status)}
                    </div>
                    <p class="small mb-1"><strong>Type:</strong> ${escapeHtml(l.leave_type)} (${Number(l.total_days)} days: ${escapeHtml(l.formatted_start)} to ${escapeHtml(l.formatted_end)})</p>
                    <div class="p-3 bg-light rounded border small">${escapeHtml(l.reason)}</div>
                    ${rem}
                `);
            });
        });

        // ==================================================================
        // ADMINISTRATOR PORTAL HANDLERS
        // ==================================================================

        // A. Admin Admission Management
        $(document).on('click', '.js-admin-view-admission', function () {
            const id = $(this).data('admission-id');
            const modal = bootstrap.Modal.getOrCreateInstance(document.getElementById('recordDetailModal'));
            $('#recordDetailModalTitle').html('<i class="bi bi-file-earmark-person text-primary me-2"></i>Applicant Dossier');
            $('#recordDetailModalBody').html('<div class="text-center py-4 text-muted">Loading...</div>');
            $('#recordDetailModalFooter').html('<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>');
            modal.show();

            $.getJSON(base + 'actions/admin-admissions.php', { action: 'details', admission_id: id }).done(function (res) {
                const a = res.data.admission;
                $('#recordDetailModalBody').html(`
                    <div class="d-flex justify-content-between align-items-center pb-2 mb-3 border-bottom">
                        <div>
                            <div class="mono fw-bold text-primary h5 mb-0">${escapeHtml(a.application_number)}</div>
                            <small class="text-muted">Applied ${escapeHtml(a.formatted_date)}</small>
                        </div>
                        ${statusBadgeHtml(a.admission_status)}
                    </div>
                    <div class="row g-2 small">
                        <div class="col-md-6"><strong>Applicant:</strong> ${escapeHtml(a.applicant_name)}</div>
                        <div class="col-md-6"><strong>DOB / Gender:</strong> ${escapeHtml(a.formatted_dob)} / ${escapeHtml(a.gender)}</div>
                        <div class="col-md-6"><strong>Email:</strong> ${escapeHtml(a.applicant_email)}</div>
                        <div class="col-md-6"><strong>Mobile:</strong> ${escapeHtml(a.applicant_mobile)}</div>
                        <div class="col-md-6"><strong>Course:</strong> ${escapeHtml(a.course)} (${escapeHtml(a.study_mode)})</div>
                        <div class="col-md-6"><strong>Qualifying Exam:</strong> ${escapeHtml(a.qualifying_exam)} (${escapeHtml(a.percentage_cgpa)} ${escapeHtml(a.score_type)})</div>
                        <div class="col-12"><strong>Address:</strong> ${escapeHtml(a.address)}</div>
                        ${a.register_number ? `<div class="col-12"><strong>Provisioned Register No:</strong> <span class="mono text-success fw-bold">${escapeHtml(a.register_number)}</span></div>` : ''}
                        ${a.admin_remarks ? `<div class="col-12"><strong>Admin Remarks:</strong> ${escapeHtml(a.admin_remarks)}</div>` : ''}
                    </div>
                `);
            });
        });

        $(document).on('click', '.js-admin-admission-action', function () {
            const action = $(this).data('action');
            const id = $(this).data('admission-id');
            const appNo = $(this).data('app-no');
            const name = $(this).data('name');
            const labels = { approve: ['Approve Admission & Provision Account', 'btn-success', 'Approve'], under_review: ['Mark Under Review', 'btn-warning', 'Mark Under Review'], reject: ['Reject Admission Application', 'btn-danger', 'Reject'] };
            const [title, btnCls, btnTxt] = labels[action] || ['Confirm', 'btn-primary', 'Confirm'];

            showConfirmModal({
                title: title,
                html: `
                    <p class="mb-2">Application <strong class="mono">${escapeHtml(appNo)}</strong> — <strong>${escapeHtml(name)}</strong></p>
                    <label class="form-label small">Administrator Remarks (Optional)</label>
                    <textarea id="confirmModalRemarks" class="form-control form-control-sm" rows="2" placeholder="Enter review remarks..."></textarea>
                `,
                confirmText: btnTxt,
                confirmClass: btnCls,
                onConfirm: function (remarks) {
                    $.ajax({
                        url: base + 'actions/admin-admissions.php',
                        method: 'POST',
                        data: { action: action, admission_id: id, admin_remarks: remarks || '', csrf_token: getCsrfToken() },
                        dataType: 'json',
                        headers: { 'X-Requested-With': 'XMLHttpRequest' }
                    })
                    .done(function (res) {
                        showToast('success', res.message);
                        if (res.data && res.data.credentials) {
                            const c = res.data.credentials;
                            $('#provisionedCredentialsDetails').html(`
                                <div class="col-md-3"><strong>Student:</strong> ${escapeHtml(c.student_name)}</div>
                                <div class="col-md-3"><strong>Register No:</strong> <span class="mono text-primary fw-bold">${escapeHtml(c.register_number)}</span></div>
                                <div class="col-md-3"><strong>Email:</strong> ${escapeHtml(c.email)}</div>
                                <div class="col-md-3"><strong>Temp Password:</strong> <code class="fs-6 text-danger fw-bold">${escapeHtml(c.temp_password)}</code></div>
                            `);
                            $('#provisionedCredentialsBox').removeClass('d-none');
                            $('html, body').animate({ scrollTop: 0 }, 250);
                        } else {
                            setTimeout(function () { window.location.reload(); }, 800);
                        }
                    })
                    .fail(function (xhr) {
                        showToast('error', (xhr.responseJSON && xhr.responseJSON.message) || 'Action failed.');
                    });
                }
            });
        });

        // B. Admin Student Management
        $('#openAddStudentModalBtn').on('click', function () {
            $('#studentFormModalTitle').text('Add New Student');
            $('#stuFormAction').val('add');
            $('#stuFormId').val('0');
            $('#adminStudentForm')[0].reset();
            $('#stuPasswordRow').show();
            bootstrap.Modal.getOrCreateInstance(document.getElementById('studentFormModal')).show();
        });

        $(document).on('click', '.js-admin-edit-student', function () {
            const stu = $(this).data('student');
            $('#studentFormModalTitle').text(`Edit Student (${stu.register_number})`);
            $('#stuFormAction').val('edit');
            $('#stuFormId').val(stu.student_id);
            $('#stuName').val(stu.student_name);
            $('#stuEmail').val(stu.email);
            $('#stuMobile').val(stu.mobile);
            $('#stuDob').val(stu.dob || '2006-01-01');
            $('#stuGender').val(stu.gender || 'Male');
            $('#stuCourseId').val(stu.course_id || 1);
            $('#stuSemester').val(stu.semester || 1);
            $('#stuStudyMode').val(stu.study_mode || 'Regular');
            $('#stuExam').val(stu.qualifying_exam || '2nd PUC');
            $('#stuScoreType').val(stu.score_type || 'Percentage');
            $('#stuScore').val(stu.percentage_cgpa || '80.00');
            $('#stuAddress').val(stu.address || '');
            $('#stuPasswordRow').hide();
            bootstrap.Modal.getOrCreateInstance(document.getElementById('studentFormModal')).show();
        });

        $('#adminStudentForm').on('submit', function (e) {
            e.preventDefault();
            $.ajax({
                url: base + 'actions/admin-students.php',
                method: 'POST',
                data: $(this).serialize(),
                dataType: 'json',
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .done(function (res) {
                bootstrap.Modal.getOrCreateInstance(document.getElementById('studentFormModal')).hide();
                showToast('success', res.message);
                if (res.data && res.data.credentials) {
                    const c = res.data.credentials;
                    $('#studentCredsAlert').removeClass('d-none').html(`<strong>Student Created:</strong> ${escapeHtml(c.student_name)} | Register No: <code class="fw-bold">${escapeHtml(c.register_number)}</code> | Temporary Password: <code class="text-danger fw-bold">${escapeHtml(c.temp_password)}</code>`);
                } else {
                    setTimeout(function () { window.location.reload(); }, 700);
                }
            })
            .fail(function (xhr) {
                showToast('error', (xhr.responseJSON && xhr.responseJSON.message) || 'Failed to save student.');
            });
        });

        $(document).on('click', '.js-admin-view-student', function () {
            const id = $(this).data('student-id');
            const modal = bootstrap.Modal.getOrCreateInstance(document.getElementById('recordDetailModal'));
            $('#recordDetailModalTitle').html('<i class="bi bi-person-vcard text-primary me-2"></i>Student Profile &amp; Fee Summary');
            $('#recordDetailModalBody').html('<div class="text-center py-4 text-muted">Loading...</div>');
            $('#recordDetailModalFooter').html('<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>');
            modal.show();
            $.getJSON(base + 'actions/admin-students.php', { action: 'details', student_id: id }).done(function (res) {
                const s = res.data.student;
                $('#recordDetailModalBody').html(`
                    <div class="row g-2 small">
                        <div class="col-md-6"><strong>Name:</strong> ${escapeHtml(s.student_name)}</div>
                        <div class="col-md-6"><strong>Register No:</strong> <span class="mono fw-bold text-primary">${escapeHtml(s.register_number)}</span></div>
                        <div class="col-md-6"><strong>Course:</strong> ${escapeHtml(s.course)} (Sem ${Number(s.semester)})</div>
                        <div class="col-md-6"><strong>DOB / Gender:</strong> ${escapeHtml(s.formatted_dob)} / ${escapeHtml(s.gender)}</div>
                        <div class="col-md-6"><strong>Email:</strong> ${escapeHtml(s.email)}</div>
                        <div class="col-md-6"><strong>Mobile:</strong> ${escapeHtml(s.mobile)}</div>
                        <div class="col-md-4"><strong>Net Fee:</strong> ${escapeHtml(s.formatted_total_fee)}</div>
                        <div class="col-md-4"><strong>Verified Paid:</strong> <span class="text-success fw-bold">${escapeHtml(s.formatted_paid)}</span></div>
                        <div class="col-md-4"><strong>Pending:</strong> <span class="text-danger fw-bold">${escapeHtml(s.formatted_pending)}</span></div>
                        <div class="col-12"><strong>Address:</strong> ${escapeHtml(s.address)}</div>
                    </div>
                `);
            });
        });

        $(document).on('click', '.js-admin-reset-pwd', function () {
            const id = $(this).data('student-id');
            const name = $(this).data('name');
            showConfirmModal({
                title: 'Reset Student Password',
                html: `Generate a new secure temporary password for <strong>${escapeHtml(name)}</strong>?`,
                confirmText: 'Reset Password',
                confirmClass: 'btn-warning',
                onConfirm: function () {
                    $.ajax({
                        url: base + 'actions/admin-students.php',
                        method: 'POST',
                        data: { action: 'reset_password', student_id: id, csrf_token: getCsrfToken() },
                        dataType: 'json',
                        headers: { 'X-Requested-With': 'XMLHttpRequest' }
                    })
                    .done(function (res) {
                        showToast('success', res.message);
                        if (res.data && res.data.temp_password) {
                            $('#studentCredsAlert').removeClass('d-none').html(`<strong>Password Reset:</strong> Register No <code class="fw-bold">${escapeHtml(res.data.register_number)}</code> | New Temporary Password: <code class="text-danger fw-bold">${escapeHtml(res.data.temp_password)}</code>`);
                        }
                    })
                    .fail(function (xhr) { showToast('error', (xhr.responseJSON && xhr.responseJSON.message) || 'Reset failed.'); });
                }
            });
        });

        $(document).on('click', '.js-admin-toggle-student', function () {
            const id = $(this).data('student-id');
            const nextStatus = $(this).data('next-status');
            const name = $(this).data('name');
            showConfirmModal({
                title: nextStatus ? 'Activate Student Account' : 'Deactivate Student Account',
                message: `Are you sure you want to ${nextStatus ? 'activate' : 'deactivate'} ${name}?`,
                confirmText: nextStatus ? 'Activate' : 'Deactivate',
                confirmClass: nextStatus ? 'btn-success' : 'btn-danger',
                onConfirm: function () {
                    $.ajax({
                        url: base + 'actions/admin-students.php',
                        method: 'POST',
                        data: { action: 'toggle_active', student_id: id, is_active: nextStatus, csrf_token: getCsrfToken() },
                        dataType: 'json',
                        headers: { 'X-Requested-With': 'XMLHttpRequest' }
                    })
                    .done(function (res) { showToast('success', res.message); setTimeout(function () { window.location.reload(); }, 600); })
                    .fail(function (xhr) { showToast('error', (xhr.responseJSON && xhr.responseJSON.message) || 'Update failed.'); });
                }
            });
        });

        // C. Admin Fees & Payment Verification
        $(document).on('click', '.js-admin-verify-payment', function () {
            const id = $(this).data('payment-id');
            const txn = $(this).data('txn');
            const status = $(this).data('status');
            showConfirmModal({
                title: `${status} Simulated Payment`,
                html: `<p class="mb-2">Update transaction <strong class="mono">${escapeHtml(txn)}</strong> to <strong>${escapeHtml(status)}</strong>?</p><input type="text" id="confirmModalRemarks" class="form-control form-control-sm" placeholder="Optional admin note...">`,
                confirmText: status === 'Verified' ? 'Verify Payment' : 'Reject Payment',
                confirmClass: status === 'Verified' ? 'btn-success' : 'btn-danger',
                onConfirm: function (note) {
                    $.ajax({
                        url: base + 'actions/admin-fees.php',
                        method: 'POST',
                        data: { action: 'verify_payment', payment_id: id, verification_status: status, admin_note: note || '', csrf_token: getCsrfToken() },
                        dataType: 'json',
                        headers: { 'X-Requested-With': 'XMLHttpRequest' }
                    })
                    .done(function (res) { showToast('success', res.message); setTimeout(function () { window.location.reload(); }, 600); })
                    .fail(function (xhr) { showToast('error', (xhr.responseJSON && xhr.responseJSON.message) || 'Verification failed.'); });
                }
            });
        });

        $(document).on('submit', '.js-fee-structure-form', function (e) {
            e.preventDefault();
            $.ajax({
                url: base + 'actions/admin-fees.php',
                method: 'POST',
                data: $(this).serialize(),
                dataType: 'json',
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .done(function (res) { showToast('success', res.message); setTimeout(function () { window.location.reload(); }, 700); })
            .fail(function (xhr) { showToast('error', (xhr.responseJSON && xhr.responseJSON.message) || 'Failed to update fee structure.'); });
        });

        $('#adminFeeAdjustmentForm').on('submit', function (e) {
            e.preventDefault();
            $.ajax({
                url: base + 'actions/admin-fees.php',
                method: 'POST',
                data: $(this).serialize(),
                dataType: 'json',
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .done(function (res) { showToast('success', res.message); setTimeout(function () { window.location.reload(); }, 700); })
            .fail(function (xhr) { showToast('error', (xhr.responseJSON && xhr.responseJSON.message) || 'Failed to record adjustment.'); });
        });

        // D. Admin Examinations & Results
        $('#createExamForm').on('submit', function (e) {
            e.preventDefault();
            $.ajax({
                url: base + 'actions/admin-exams.php',
                method: 'POST',
                data: $(this).serialize(),
                dataType: 'json',
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .done(function (res) {
                bootstrap.Modal.getOrCreateInstance(document.getElementById('createExamModal')).hide();
                showToast('success', res.message);
                setTimeout(function () { window.location.reload(); }, 600);
            })
            .fail(function (xhr) { showToast('error', (xhr.responseJSON && xhr.responseJSON.message) || 'Failed to create exam.'); });
        });

        $(document).on('click', '.js-admin-edit-exam-status', function () {
            const ex = $(this).data('exam');
            $('#updExamId').val(ex.exam_id);
            $('#updExamLabel').val(`${ex.exam_code} — ${ex.subject_name}`);
            $('#updExamStatus').val(ex.status);
            $('#updExamDate').val(ex.exam_date || '');
            $('#updExamTime').val(ex.exam_time || '');
            $('#updExamVenue').val(ex.venue || '');
            bootstrap.Modal.getOrCreateInstance(document.getElementById('updateExamStatusModal')).show();
        });

        $('#updateExamStatusForm').on('submit', function (e) {
            e.preventDefault();
            $.ajax({
                url: base + 'actions/admin-exams.php',
                method: 'POST',
                data: $(this).serialize(),
                dataType: 'json',
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .done(function (res) {
                bootstrap.Modal.getOrCreateInstance(document.getElementById('updateExamStatusModal')).hide();
                showToast('success', res.message);
                setTimeout(function () { window.location.reload(); }, 600);
            })
            .fail(function (xhr) { showToast('error', (xhr.responseJSON && xhr.responseJSON.message) || 'Update failed.'); });
        });

        $(document).on('click', '.js-admin-open-results', function () {
            const examId = $(this).data('exam-id');
            const modal = bootstrap.Modal.getOrCreateInstance(document.getElementById('examResultsModal'));
            $('#resExamId').val(examId);
            $('#examResultsModalBody').html('<div class="text-center py-4 text-muted">Loading student roster...</div>');
            modal.show();

            $.getJSON(base + 'actions/admin-exams.php', { action: 'exam_roster', exam_id: examId }).done(function (res) {
                const ex = res.data.exam;
                const students = res.data.students || [];
                $('#examResultsModalTitle').text(`Marks & Results — ${ex.exam_code} (${ex.subject_name})`);
                if (students.length === 0) {
                    $('#examResultsModalBody').html('<div class="alert alert-warning mb-0">No active students enrolled in this course and semester.</div>');
                    return;
                }
                let rows = '';
                students.forEach(function (st) {
                    rows += `
                        <tr>
                            <td class="mono small fw-semibold">${escapeHtml(st.register_number)}</td>
                            <td class="small fw-semibold">${escapeHtml(st.student_name)}</td>
                            <td style="width:130px;"><input type="number" step="0.01" min="0" max="${Number(ex.max_marks)}" name="marks[${Number(st.student_id)}]" class="form-control form-control-sm" value="${st.marks_obtained !== null ? escapeHtml(st.marks_obtained) : ''}" placeholder="0–${Number(ex.max_marks)}"></td>
                            <td style="width:130px;">
                                <select name="result_status[${Number(st.student_id)}]" class="form-select form-select-sm">
                                    <option value="Pass" ${st.result_status === 'Pass' ? 'selected' : ''}>Pass</option>
                                    <option value="Fail" ${st.result_status === 'Fail' ? 'selected' : ''}>Fail</option>
                                    <option value="Absent" ${st.result_status === 'Absent' ? 'selected' : ''}>Absent</option>
                                </select>
                            </td>
                            <td><input type="text" name="remarks[${Number(st.student_id)}]" class="form-control form-control-sm" value="${escapeHtml(st.remarks || '')}" placeholder="Optional remarks"></td>
                            <td class="small">${st.grade ? `<span class="badge bg-primary-subtle text-primary">${escapeHtml(st.grade)}</span>` : '—'}</td>
                        </tr>
                    `;
                });
                $('#examResultsModalBody').html(`
                    <div class="mb-2 small text-muted">Max Marks: <strong>${Number(ex.max_marks)}</strong> &bull; Passing Marks: <strong>${Number(ex.passing_marks)}</strong> &bull; Course: <strong>${escapeHtml(ex.course_name)} (Sem ${Number(ex.semester)})</strong></div>
                    <div class="table-responsive"><table class="table table-sm erp-table mb-0"><thead><tr><th>Reg No</th><th>Student</th><th>Marks</th><th>Status</th><th>Remarks</th><th>Grade</th></tr></thead><tbody>${rows}</tbody></table></div>
                `);
            });
        });

        $('#saveExamResultsForm').on('submit', function (e) {
            e.preventDefault();
            $.ajax({
                url: base + 'actions/admin-exams.php',
                method: 'POST',
                data: $(this).serialize(),
                dataType: 'json',
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .done(function (res) {
                bootstrap.Modal.getOrCreateInstance(document.getElementById('examResultsModal')).hide();
                showToast('success', res.message);
                setTimeout(function () { window.location.reload(); }, 700);
            })
            .fail(function (xhr) { showToast('error', (xhr.responseJSON && xhr.responseJSON.message) || 'Failed to save results.'); });
        });

        // E. Admin Leave Management
        $(document).on('click', '.js-admin-view-leave', function () {
            const id = $(this).data('leave-id');
            const modal = bootstrap.Modal.getOrCreateInstance(document.getElementById('recordDetailModal'));
            $('#recordDetailModalTitle').html('<i class="bi bi-calendar2-week text-warning me-2"></i>Leave Application Details');
            $('#recordDetailModalBody').html('<div class="text-center py-4 text-muted">Loading...</div>');
            $('#recordDetailModalFooter').html('<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>');
            modal.show();
            $.getJSON(base + 'actions/admin-leaves.php', { action: 'details', leave_id: id }).done(function (res) {
                const l = res.data.leave;
                $('#recordDetailModalBody').html(`
                    <div class="d-flex justify-content-between pb-2 mb-3 border-bottom">
                        <span class="h5 mono text-primary mb-0">${escapeHtml(l.leave_reference_number)}</span>
                        ${statusBadgeHtml(l.status)}
                    </div>
                    <div class="row g-2 small mb-2">
                        <div class="col-6"><strong>Student:</strong> ${escapeHtml(l.student_name)} (<span class="mono">${escapeHtml(l.register_number)}</span>)</div>
                        <div class="col-6"><strong>Leave Type:</strong> ${escapeHtml(l.leave_type)}</div>
                        <div class="col-6"><strong>Duration:</strong> ${escapeHtml(l.formatted_start)} to ${escapeHtml(l.formatted_end)} (${Number(l.total_days)}d)</div>
                        <div class="col-6"><strong>Applied On:</strong> ${escapeHtml(l.formatted_app_date)}</div>
                    </div>
                    <div class="p-3 bg-light rounded border small">${escapeHtml(l.reason)}</div>
                    ${l.admin_remarks ? `<div class="mt-2 p-2 rounded bg-primary-subtle small"><strong>Remarks:</strong> ${escapeHtml(l.admin_remarks)}</div>` : ''}
                `);
            });
        });

        $(document).on('click', '.js-admin-leave-action', function () {
            const id = $(this).data('leave-id');
            const ref = $(this).data('ref');
            const status = $(this).data('status');
            showConfirmModal({
                title: `${status === 'Approved' ? 'Approve' : 'Reject'} Leave Request`,
                html: `<p class="mb-2">Set leave <strong class="mono">${escapeHtml(ref)}</strong> to <strong>${escapeHtml(status)}</strong>?</p><textarea id="confirmModalRemarks" class="form-control form-control-sm" rows="2" placeholder="Optional administrator remarks..."></textarea>`,
                confirmText: status === 'Approved' ? 'Approve' : 'Reject',
                confirmClass: status === 'Approved' ? 'btn-success' : 'btn-danger',
                onConfirm: function (remarks) {
                    $.ajax({
                        url: base + 'actions/admin-leaves.php',
                        method: 'POST',
                        data: { leave_id: id, status: status, admin_remarks: remarks || '', csrf_token: getCsrfToken() },
                        dataType: 'json',
                        headers: { 'X-Requested-With': 'XMLHttpRequest' }
                    })
                    .done(function (res) { showToast('success', res.message); setTimeout(function () { window.location.reload(); }, 600); })
                    .fail(function (xhr) { showToast('error', (xhr.responseJSON && xhr.responseJSON.message) || 'Failed to update leave.'); });
                }
            });
        });
    });
})(jQuery);
