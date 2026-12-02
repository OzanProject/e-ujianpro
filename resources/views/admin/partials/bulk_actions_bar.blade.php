@php
    $entityLabel = $entityLabel ?? 'data';
@endphp

<div id="bulkActionBar" class="alert alert-light border shadow-sm d-none mb-3 py-2 px-3">
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between">
        <div class="mb-2 mb-md-0">
            <i class="fas fa-check-square text-primary mr-1"></i>
            <strong class="bulk-selected-count">0</strong> {{ $entityLabel }} dipilih
        </div>
        <div class="d-flex flex-wrap align-items-center">
            @if(!empty($resetRoute))
                <form id="bulkResetPasswordForm" action="{{ $resetRoute }}" method="POST" class="d-inline mr-2 mb-1 mb-md-0">
                    @csrf
                    <div class="bulk-hidden-ids"></div>
                    <button type="button"
                            class="btn btn-warning btn-sm font-weight-bold js-bulk-submit"
                            data-form="#bulkResetPasswordForm"
                            data-confirm="Reset password {{ $entityLabel }} terpilih menjadi default 12345678?">
                        <i class="fas fa-key mr-1"></i> Reset Password (12345678)
                    </button>
                </form>
            @endif

            @if(!empty($deleteRoute))
                <form id="bulkDeleteForm" action="{{ $deleteRoute }}" method="POST" class="d-inline mb-1 mb-md-0">
                    @csrf
                    <div class="bulk-hidden-ids"></div>
                    <button type="button"
                            class="btn btn-danger btn-sm font-weight-bold js-bulk-submit"
                            data-form="#bulkDeleteForm"
                            data-confirm="Yakin ingin menghapus {{ $entityLabel }} yang dipilih? Data tidak dapat dikembalikan!">
                        <i class="fas fa-trash mr-1"></i> Hapus Terpilih
                    </button>
                </form>
            @endif
        </div>
    </div>
</div>

@push('scripts')
<script>
    (function () {
        document.addEventListener('DOMContentLoaded', function () {
            const checkAll = document.getElementById('check-all');
            const bulkBar = document.getElementById('bulkActionBar');
            const itemChecks = Array.from(document.querySelectorAll('.item-check'));

            if (!bulkBar || itemChecks.length === 0) {
                if (checkAll) {
                    checkAll.disabled = true;
                }
                return;
            }

            function syncBulkState() {
                const checked = itemChecks.filter(cb => cb.checked);
                document.querySelectorAll('.bulk-selected-count').forEach(el => {
                    el.textContent = checked.length;
                });

                if (checked.length > 0) {
                    bulkBar.classList.remove('d-none');
                } else {
                    bulkBar.classList.add('d-none');
                }

                if (checkAll) {
                    checkAll.checked = checked.length > 0 && checked.length === itemChecks.length;
                    checkAll.indeterminate = checked.length > 0 && checked.length < itemChecks.length;
                }
            }

            if (checkAll) {
                checkAll.addEventListener('change', function () {
                    itemChecks.forEach(cb => {
                        cb.checked = checkAll.checked;
                    });
                    syncBulkState();
                });
            }

            itemChecks.forEach(cb => {
                cb.addEventListener('change', syncBulkState);
            });

            document.querySelectorAll('.js-bulk-submit').forEach(btn => {
                btn.addEventListener('click', function () {
                    const checked = itemChecks.filter(cb => cb.checked);
                    if (checked.length === 0) {
                        return;
                    }

                    const confirmMsg = btn.getAttribute('data-confirm');
                    if (confirmMsg && !window.confirm(confirmMsg)) {
                        return;
                    }

                    const form = document.querySelector(btn.getAttribute('data-form'));
                    const container = form.querySelector('.bulk-hidden-ids');
                    container.innerHTML = '';

                    checked.forEach(cb => {
                        const input = document.createElement('input');
                        input.type = 'hidden';
                        input.name = 'ids[]';
                        input.value = cb.value;
                        container.appendChild(input);
                    });

                    form.submit();
                });
            });
        });
    })();
</script>
@endpush
