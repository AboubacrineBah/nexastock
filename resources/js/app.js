import 'bootstrap';

// Total indicatif : le serveur recalcule toujours les prix.
const saleForm = document.querySelector('[data-sale]');
if (saleForm) {
    const refresh = () => {
        let total = 0;
        saleForm.querySelectorAll('[data-line]').forEach((line) => {
            const product = line.querySelector('[data-product]').selectedOptions[0];
            const price = Number(product?.dataset[line.querySelector('[data-packaging]').value] ?? 0);
            total += price * Number(line.querySelector('[data-quantity]').value || 0);
        });
        saleForm.querySelector('[data-total]').textContent = total.toLocaleString('fr-FR');
    };
    saleForm.addEventListener('input', refresh);
    refresh();
}

// Partage natif du PDF (mobile, HTTPS) sans lien public.
const share = document.querySelector('[data-share]');
if (share && navigator.canShare?.({ files: [new File([], 'test.pdf', { type: 'application/pdf' })] })) {
    share.hidden = false;
    share.addEventListener('click', async () => {
        try {
            const response = await fetch(share.dataset.share);
            if (!response.ok) throw new Error(`HTTP ${response.status}`);
            const file = new File([await response.blob()], share.dataset.filename, { type: 'application/pdf' });
            await navigator.share({ files: [file] });
        } catch (error) {
            if (error.name !== 'AbortError') share.textContent = 'Partage impossible : téléchargez le ticket';
        }
    });
}
