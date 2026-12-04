document.addEventListener('DOMContentLoaded', () => {
    // 1. Part par personne en direct + validation du formulaire de dépense
    const marker = document.querySelector('input[name="action"][value="add_expense"]');
    if (marker) {
        const form = marker.form;
        const amountInput = form.querySelector('input[name="amount"]');
        const boxes = form.querySelectorAll('input[name="participants[]"]');
        const preview = document.getElementById('share-preview');

        const getAmount = () => parseFloat(amountInput.value.replace(',', '.'));
        const getCount = () => [...boxes].filter(b => b.checked).length;

        const updatePreview = () => {
            const amount = getAmount();
            const count = getCount();
            if (!(amount > 0) || count === 0) {
                preview.textContent = '';
                return;
            }
            const part = (amount / count).toFixed(2).replace('.', ',');
            preview.textContent = 'Part par personne : ' + part + ' DT (' + count + ' personne(s))';
        };

        amountInput.addEventListener('input', updatePreview);
        boxes.forEach(b => b.addEventListener('change', updatePreview));

        form.addEventListener('submit', (event) => {
            if (!(getAmount() > 0)) {
                event.preventDefault();
                preview.textContent = 'Entrez un montant positif.';
                preview.className = 'error';
            } else if (getCount() === 0) {
                event.preventDefault();
                preview.textContent = 'Choisissez au moins un participant.';
                preview.className = 'error';
            }
        });
    }

    // 2. Filtre de la liste des dépenses
    const filter = document.getElementById('filter');
    const table = document.getElementById('expenses-table');
    if (filter && table) {
        filter.addEventListener('input', () => {
            const text = filter.value.toLowerCase();
            table.querySelectorAll('tr').forEach((row, i) => {
                if (i === 0) return; // garder l'en-tête
                row.style.display = row.textContent.toLowerCase().includes(text) ? '' : 'none';
            });
        });
    }
});