<?php
// Success modal that opens when the page loads, with an animated check (CSS in css/global.css).
// Set before including: $success_title, $success_message (HTML, escape user data yourself)
// and $success_param, the query parameter that triggered it. It's removed from the URL so a refresh doesn't show it again.
?>
<div class="modal fade" id="successModal" tabindex="-1" aria-labelledby="successModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 text-center p-4">
            <div class="success-icon d-flex align-items-center justify-content-center rounded-circle bg-success-subtle text-success mx-auto mb-3" style="width: 72px; height: 72px">
                <svg viewBox="0 0 24 24" width="40" height="40" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M5 12.5l4.5 4.5L19 7.5" pathLength="1" />
                </svg>
            </div>
            <h2 class="h5 fw-semibold mb-2" id="successModalTitle"><?= $success_title ?></h2>
            <p class="text-body-secondary mb-4"><?= $success_message ?></p>
            <button type="button" class="btn btn-primary w-100 py-2 fw-medium" data-bs-dismiss="modal">Oke</button>
        </div>
    </div>
</div>
<script>
    // Runs after Bootstrap's script (loaded in the footer)
    document.addEventListener('DOMContentLoaded', () => {
        bootstrap.Modal.getOrCreateInstance('#successModal').show();
        const url = new URL(location);
        url.searchParams.delete('<?= $success_param ?>');
        history.replaceState(null, '', url);
    });
</script>