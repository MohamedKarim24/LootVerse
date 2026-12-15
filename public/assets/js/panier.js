document.addEventListener('DOMContentLoaded', () => {
    const buttons = document.querySelectorAll('.btn-add-cart');
    const removeButtons = document.querySelectorAll('.btn-remove-cart');
    const countSpan = document.getElementById('panier-count');

    buttons.forEach(btn => {
        btn.addEventListener('click', () => {
            const productId = btn.getAttribute('data-id');
            const originalText = btn.textContent;
            const formData = new FormData();
            formData.append('action', 'add');
            formData.append('id', productId);

            fetch('panier.php', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    if (countSpan) countSpan.textContent = data.count;
                    btn.textContent = 'Ajouté !';
                    setTimeout(() => btn.textContent = originalText, 1000);
                } else {
                    btn.textContent = data.error || 'Erreur';
                    setTimeout(() => btn.textContent = originalText, 1500);
                }
            })
            .catch(err => console.error('Erreur panier:', err));
        });
    });

    removeButtons.forEach(btn => {
        btn.addEventListener('click', () => {
            const productId = btn.getAttribute('data-id');
            const formData = new FormData();
            formData.append('action', 'remove');
            formData.append('id', productId);
            btn.disabled = true;

            fetch('panier.php', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    if (countSpan) countSpan.textContent = data.count;
                    window.location.reload();
                } else {
                    btn.disabled = false;
                    btn.textContent = data.error || 'Erreur';
                }
            })
            .catch(err => {
                btn.disabled = false;
                console.error('Erreur panier:', err);
            });
        });
    });
});
