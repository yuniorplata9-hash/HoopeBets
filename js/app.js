// HoopBets - app.js

// Calcular ganancia en tiempo real
document.querySelectorAll('.apuesta-form').forEach(form => {
    const radios = form.querySelectorAll('input[type="radio"]');
    const montoInput = form.querySelector('.monto-input');
    const gananciaVal = form.querySelector('.ganancia-val');
    const cuotaHidden = form.querySelector('.cuota-hidden');

    function calcularGanancia() {
        const checked = form.querySelector('input[type="radio"]:checked');
        const monto = parseFloat(montoInput?.value) || 0;
        if (checked && monto > 0) {
            const cuota = parseFloat(checked.dataset.cuota);
            cuotaHidden.value = cuota;
            const ganancia = (monto * cuota).toFixed(2);
            if (gananciaVal) gananciaVal.textContent = '$' + ganancia;
        }
    }

    radios.forEach(r => r.addEventListener('change', calcularGanancia));
    montoInput?.addEventListener('input', calcularGanancia);
});

// Confirmar apuesta antes de enviar
document.querySelectorAll('.btn-apostar').forEach(btn => {
    btn.addEventListener('click', function(e) {
        const form = this.closest('form');
        const checked = form.querySelector('input[type="radio"]:checked');
        const monto = parseFloat(form.querySelector('.monto-input')?.value);
        if (!checked) {
            e.preventDefault();
            alert('Selecciona un equipo antes de apostar.');
            return;
        }
        if (!monto || monto < 1) {
            e.preventDefault();
            alert('Ingresa un monto válido (mínimo $100).');
            return;
        }
        const cuota = checked.dataset.cuota;
        const ganancia = (monto * parseFloat(cuota)).toFixed(2);
        const equipo = checked.nextElementSibling.querySelector('.cuota-team').textContent;
        if (!confirm(`¿Confirmar apuesta?\n\nEquipo: ${equipo}\nMonto: $${monto.toFixed(2)}\nCuota: ${cuota}x\nGanancia potencial: $${ganancia}`)) {
            e.preventDefault();
        }
    });
});

// Auto-ocultar alertas
const alerts = document.querySelectorAll('.alert');
alerts.forEach(alert => {
    setTimeout(() => {
        alert.style.transition = 'opacity 0.5s';
        alert.style.opacity = '0';
        setTimeout(() => alert.remove(), 500);
    }, 5000);
});
