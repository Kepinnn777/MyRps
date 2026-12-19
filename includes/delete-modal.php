<?php
// Delete confirmation. Open it with a button that has data-bs-toggle="modal" data-bs-target="#deleteModal" data-id="..." data-name="...".
// Set before including: $delete_title and $delete_note (shown after the name). It posts action=delete and the id to the page.
?>
<div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="post" class="modal-content border-0 rounded-4 text-center p-4">
            <div class="d-flex align-items-center justify-content-center rounded-circle bg-danger-subtle text-danger mx-auto mb-3" style="width: 72px; height: 72px">
                <i class="bi bi-trash" style="font-size: 2rem"></i>
            </div>
            <h2 class="h5 fw-semibold mb-2" id="deleteModalTitle"><?= $delete_title ?></h2>
            <p class="text-body-secondary mb-4">
                <span class="fw-medium text-body" id="deleteName"></span> <?= $delete_note ?>
            </p>
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" id="deleteId">
            <div class="d-flex gap-2">
                <button type="button" class="btn border flex-fill py-2" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-danger flex-fill py-2 fw-medium">Hapus</button>
            </div>
        </form>
    </div>
</div>
<script>
    document.getElementById('deleteModal').addEventListener('show.bs.modal', e => {
        document.getElementById('deleteId').value = e.relatedTarget.dataset.id;
        document.getElementById('deleteName').textContent = e.relatedTarget.dataset.name;
    });
</script>