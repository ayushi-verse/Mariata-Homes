<?php /** Confirmation dialog used by every Delete button (CRUD: Delete). */ ?>
<dialog id="deleteDialog" class="dialog">
    <form method="post" action="<?= h(url('admin/delete.php')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="">
        <input type="hidden" name="kind" value="">
        <h2>Delete record?</h2>
        <p>This permanently deletes <strong data-name></strong><span data-detail>, their applications, illness records and login account</span>. This cannot be undone.</p>
        <div class="dialog-actions">
            <button type="button" class="btn btn-secondary" data-close>Cancel</button>
            <button type="submit" class="btn btn-danger">Delete permanently</button>
        </div>
    </form>
</dialog>
