document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('wppr-form');
    const message = document.getElementById('wppr-message');

    if (!form || !message) return;

    form.addEventListener('submit', async (e) => {
        e.preventDefault();

        const formData = new FormData(form);
        const data = Object.fromEntries(formData.entries());

        try {
            const response = await fetch(wppr.endpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-WP-Nonce': wppr.nonce
                },
                body: JSON.stringify(data)
            });

            const result = await response.json();

            if (!response.ok || !result.success) {
                throw new Error(result.error || 'Ошибка отправки');
            }

            form.reset();
            message.style.display = 'block';
            message.innerHTML = '<strong>Ваш отзыв отправлен на модерацию</strong>';
        } catch (err) {
            message.style.display = 'block';
            message.innerHTML = `<strong>${err.message}</strong>`;
        }
    });
});
