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

        const showPreview = (text, isError) => {
            preview.textContent = text;
            preview.className = isError ? 'preview error' : 'preview';
        };

        const updatePreview = () => {
            const amount = getAmount();
            const count = getCount();
            if (!(amount > 0) || count === 0) {
                showPreview('', false);
                return;
            }
            const part = (amount / count).toFixed(2).replace('.', ',');
            showPreview('Part par personne : ' + part + ' DT (' + count + ' personne(s))', false);
        };

        amountInput.addEventListener('input', updatePreview);
        boxes.forEach(b => b.addEventListener('change', updatePreview));

        form.addEventListener('submit', (event) => {
            if (!(getAmount() > 0)) {
                event.preventDefault();
                showPreview('Entrez un montant positif.', true);
            } else if (getCount() === 0) {
                event.preventDefault();
                showPreview('Choisissez au moins un participant.', true);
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

    // 3. Confirmation avant une action qui supprime (formulaires avec data-confirm)
    document.querySelectorAll('form[data-confirm]').forEach(form => {
        form.addEventListener('submit', (event) => {
            if (!confirm(form.dataset.confirm)) {
                event.preventDefault();
            }
        });
    });
});
