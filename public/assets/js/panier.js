document.addEventListener('DOMContentLoaded', () => {
    const buttons = document.querySelectorAll('.btn-add-cart');
    const countSpan = document.getElementById('panier-count');

    buttons.forEach(btn => {
        btn.addEventListener('click', () => {
            const productId = btn.getAttribute('data-id');
            const formData = new FormData();
            formData.append('action', 'add');
            formData.append('id', productId);

            fetch('panier.php', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.success && countSpan) {
                    countSpan.textContent = data.count;
                    btn.textContent = 'Ajouté !';
                    setTimeout(() => btn.textContent = 'Ajouter', 1000);
                }
            })
            .catch(err => console.error('Erreur panier:', err));
        });
    });
});
