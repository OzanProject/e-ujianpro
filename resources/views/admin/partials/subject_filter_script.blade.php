@push('scripts')
<script>
    (function () {
        document.addEventListener('DOMContentLoaded', function () {
            const filterInput = document.getElementById('subjectFilterInput');
            if (!filterInput) {
                return;
            }
            const items = Array.from(document.querySelectorAll('.subject-option-item'));
            filterInput.addEventListener('input', function () {
                const term = filterInput.value.trim().toLowerCase();
                items.forEach(item => {
                    const text = item.getAttribute('data-search') || '';
                    item.style.display = (term === '' || text.includes(term)) ? '' : 'none';
                });
            });
        });
    })();
</script>
@endpush
