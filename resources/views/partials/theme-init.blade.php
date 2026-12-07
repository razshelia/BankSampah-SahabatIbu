<script>
    try {
        if (localStorage.getItem('tema-sahabat-ibu') === 'terang') {
            document.documentElement.dataset.tema = 'terang';
        }
    } catch (error) {
        console.warn('Preferensi tema tidak dapat dibaca dari penyimpanan browser.', error);
    }
</script>