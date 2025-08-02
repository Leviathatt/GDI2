<script>
// Este es el nuevo _scripts.php

// --- LÓGICA PARA EL MENÚ LATERAL (SIDEBAR) ---



// --- DEFINICIÓN DE LA FUNCIÓN PARA INICIALIZAR LA FIRMA ---
// No se ejecuta sola, solo define la función para que la llamemos después.
function inicializarSignaturePad() {
    console.log("-> Iniciando pad de firma...");
    const modal = document.getElementById('signature-modal');
    if (!modal) {
        console.error("-> ERROR: Modal de firma no encontrado al inicializar.");
        return;
    }
    
    const canvas = document.getElementById('signature-pad');
    const signaturePad = new SignaturePad(canvas, { backgroundColor: 'rgb(255, 255, 255)' });
    
    const thumbnailWrapper = document.getElementById('signature-thumbnail-wrapper');
    const hiddenInput = document.getElementById('firma_digital');

    function resizeCanvas() { const ratio = Math.max(window.devicePixelRatio || 1, 1); canvas.width = canvas.offsetWidth * ratio; canvas.height = canvas.offsetHeight * ratio; canvas.getContext("2d").scale(ratio, ratio); signaturePad.clear(); }
    
    thumbnailWrapper.addEventListener('click', function() { modal.style.display = 'flex'; document.body.style.overflow = 'hidden'; setTimeout(resizeCanvas, 50); });
    document.getElementById('clear-signature').addEventListener('click', function() { signaturePad.clear(); });
    document.getElementById('save-signature').addEventListener('click', function() { if (!signaturePad.isEmpty()) { const dataURL = signaturePad.toDataURL(); hiddenInput.value = dataURL; document.getElementById('signature-thumbnail').src = dataURL; document.getElementById('signature-thumbnail').style.display = 'block'; if(document.getElementById('signature-placeholder')) document.getElementById('signature-placeholder').style.display = 'none'; } modal.style.display = 'none'; document.body.style.overflow = 'auto'; });
    
    const form = hiddenInput.closest('form');
    if (form) {
        form.addEventListener('submit', function(event) { if (hiddenInput.value === '') { alert("Por favor, provea una firma para continuar."); event.preventDefault(); } });
    }
    console.log("-> Pad de firma inicializado correctamente.");
}
// ... dentro del script ...
// --- LÓGICA PARA REGISTRAR EL SERVICE WORKER ---
 if ('serviceWorker' in navigator) {
  window.addEventListener('load', () => {
    // La ruta ahora apunta a la ubicación correcta del SW
    navigator.serviceWorker.register('/gestion_impresoras/public/sw.js') 
      .then(registration => { console.log('Service Worker registrado:', registration.scope); })
      .catch(error => { console.log('Fallo SW:', error); });
  });
}
