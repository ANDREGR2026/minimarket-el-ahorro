document.querySelectorAll('[data-password]').forEach(button => {
    button.addEventListener('click', () => {
        const input = document.getElementById(button.dataset.password);
        const visible = input.type === 'password';
        input.type = visible ? 'text' : 'password';
        button.setAttribute('aria-pressed', String(visible));
        button.setAttribute('aria-label', `${visible ? 'Ocultar' : 'Mostrar'} ${document.querySelector(`label[for="${input.id}"]`).textContent.toLowerCase()}`);
    });
});
const nueva = document.getElementById('password');
const confirmacion = document.getElementById('confirmacion');
function validarConfirmacion() {
    confirmacion.setCustomValidity(confirmacion.value && confirmacion.value !== nueva.value ? 'Las contraseñas no coinciden.' : '');
}
nueva.addEventListener('input', validarConfirmacion);
confirmacion.addEventListener('input', validarConfirmacion);
