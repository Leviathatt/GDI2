<script>
document.addEventListener('DOMContentLoaded', function() {
    const modal = document.getElementById('signature-modal');
    // Si no hay modal en esta página, no hacemos nada
    if (!modal) return;

    const canvas = document.getElementById('signature-pad');
    const signaturePad = new SignaturePad(canvas, { backgroundColor: 'rgb(255, 255, 255)' });
    const thumbnailWrapper = document.getElementById('signature-thumbnail-wrapper');
    const thumbnailImage = document.getElementById('signature-thumbnail');
    const placeholderText = document.getElementById('signature-placeholder');
    const hiddenInput = document.getElementById('firma_digital');

    // Si alguno de los elementos clave de la firma no existe, detenemos el script
    if (!canvas || !thumbnailWrapper || !hiddenInput) return;

    function resizeCanvas() {
        const ratio = Math.max(window.devicePixelRatio || 1, 1);
        canvas.width = canvas.offsetWidth * ratio;
        canvas.height = canvas.offsetHeight * ratio;
        canvas.getContext("2d").scale(ratio, ratio);
        signaturePad.clear();
    }

    thumbnailWrapper.addEventListener('click', function() {
        modal.style.display = 'flex';
        document.body.style.overflow = 'hidden';
        setTimeout(resizeCanvas, 50);
    });

    document.getElementById('clear-signature').addEventListener('click', function() {
        signaturePad.clear();
    });

    document.getElementById('save-signature').addEventListener('click', function() {
        if (!signaturePad.isEmpty()) {
            const dataURL = signaturePad.toDataURL();
            hiddenInput.value = dataURL;
            thumbnailImage.src = dataURL;
            thumbnailImage.style.display = 'block';
            if(placeholderText) placeholderText.style.display = 'none';
        }
        modal.style.display = 'none';
        document.body.style.overflow = 'auto';
    });
    
    // ===== INICIO DE LA CORRECCIÓN CLAVE =====
    // Buscamos el formulario que CONTIENE el input de la firma, sin importar su ID.
    const form = hiddenInput.closest('form');
    
    if (form) {
        form.addEventListener('submit', function (event) {
            // La validación ahora funciona en cualquier formulario
            if (signaturePad.isEmpty()) {
                // Si el input oculto está vacío, significa que no se guardó una firma
                if (hiddenInput.value === '') {
                    alert("Por favor, provea una firma para continuar.");
                    event.preventDefault(); // Detener el envío del formulario
                }
            } else {
                // Si el pad no está vacío, nos aseguramos de que el valor esté en el input
                hiddenInput.value = signaturePad.toDataURL();
            }
        });
    }
    // ===== FIN DE LA CORRECCIÓN CLAVE =====
});
</script>