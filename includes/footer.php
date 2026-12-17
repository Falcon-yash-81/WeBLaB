<?php
/**
 * Reusable Footer, Global Modals, Toast Container & JavaScript Includes
 */

declare(strict_types=1);

$basePath = $basePath ?? '';
?>
            </div><!-- /.container-fluid -->
        </main>
    </div><!-- /.portal-body -->

    <footer class="portal-footer no-print">
        <div class="container-fluid px-3 px-md-4">
            <div class="row align-items-center gy-2">
                <div class="col-md-7">
                    <div class="fw-semibold text-dark"><?= e(INSTITUTION_NAME) ?></div>
                    <div class="small text-muted">
                        <?= e(INSTITUTION_ADDRESS) ?> &bull; <?= e(INSTITUTION_EMAIL) ?> &bull; <?= e(INSTITUTION_PHONE) ?>
                    </div>
                </div>
                <div class="col-md-5 text-md-end small text-muted">
                    &copy; <?= date('Y') ?> <?= e(INSTITUTION_SHORT) ?>. Role-Based College ERP Portal (AY <?= e(ACADEMIC_YEAR) ?>).
                </div>
            </div>
        </div>
    </footer>
</div><!-- /.portal-shell -->

<!-- Toast Notification Container -->
<div class="toast-container position-fixed bottom-0 end-0 p-3 no-print" id="portalToastContainer" style="z-index: 1090;"></div>

<!-- Global Confirmation Modal -->
<div class="modal fade no-print" id="confirmActionModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header border-bottom-0 pb-1">
                <h5 class="modal-title fw-bold d-flex align-items-center gap-2" id="confirmModalTitle">
                    <i class="bi bi-question-circle-fill text-primary"></i> Confirm Action
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body pt-2" id="confirmModalBody">
                Are you sure you want to proceed?
            </div>
            <div class="modal-footer border-top-0 pt-1">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="confirmModalProceedBtn">Confirm</button>
            </div>
        </div>
    </div>
</div>

<!-- Global Record Details / Receipt Modal -->
<div class="modal fade no-print" id="recordDetailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-light">
                <h5 class="modal-title fw-bold" id="recordDetailModalTitle">Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="recordDetailModalBody">
                <div class="text-center py-4 text-muted">
                    <div class="spinner-border spinner-border-sm me-2" role="status"></div> Loading...
                </div>
            </div>
            <div class="modal-footer bg-light" id="recordDetailModalFooter">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e($basePath) ?>assets/js/script.js"></script>
</body>
</html>
