try {
    onScan.attachTo(document, {
        suffixKeyCodes: [13],
        onScan: function(barcode) {
            var active = document.activeElement;
            var tag = active && active.tagName ? active.tagName.toLowerCase() : '';
            if (tag === 'input' || tag === 'textarea' || tag === 'select') {
                return;
            }
            if (window.livewire && typeof window.livewire.emit === 'function') {
                window.livewire.emit('scan-code', barcode);
            }
        },
        onScanError: function(e) {
            // Ignorar tecleo normal que no corresponde a un código de barras
        }
    });
} catch (e) {
    console.log('Error de lectura: ', e);
}
