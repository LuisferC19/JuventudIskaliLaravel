const form = document.getElementById('loginForm');
const email = document.getElementById('email');
const password = document.getElementById('password');
const submit = document.querySelector('.lg-submit');
const mascot = document.querySelector('.lg-mascot');
const toggle = document.querySelector('.lg-password-toggle');
const caps = document.querySelector('.lg-caps');

function setMascot(state) {
  if (!mascot) return;
  mascot.classList.remove('is-happy', 'is-worried');
  if (state) mascot.classList.add(state);
}

function validateEmail(showError = true) {
  if (!email) return false;
  const valid = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.value.trim());
  email.setAttribute('aria-invalid', String(!valid && email.value !== ''));
  const target = document.getElementById('emailError');
  if (target) target.textContent = showError && email.value !== '' && !valid ? 'Ingresa un correo electrónico válido.' : '';
  return valid;
}

email?.addEventListener('blur', () => validateEmail());
email?.addEventListener('input', () => validateEmail(false));
email?.addEventListener('focus', () => setMascot('is-happy'));

password?.addEventListener('focus', () => setMascot('is-worried'));
password?.addEventListener('blur', () => setMascot());

toggle?.addEventListener('click', () => {
  if (!password) return;
  const visible = password.type === 'text';
  password.type = visible ? 'password' : 'text';
  toggle.textContent = visible ? 'Mostrar' : 'Ocultar';
  toggle.setAttribute('aria-label', visible ? 'Mostrar contraseña' : 'Ocultar contraseña');
});

document.addEventListener('keydown', (event) => {
  if (event.key === 'CapsLock') caps?.classList.toggle('is-visible', event.getModifierState('CapsLock'));
});

form?.addEventListener('submit', (event) => {
  if (!email || !password) return;
  if (!email.value.trim() || !validateEmail()) {
    event.preventDefault();
    email?.focus();
    return;
  }
  if (!password.value) {
    event.preventDefault();
    password?.focus();
    return;
  }
  submit.disabled = true;
  submit.textContent = 'Iniciando sesión...';
});

window.addEventListener('pageshow', () => {
  if (submit) {
    submit.disabled = false;
    submit.textContent = 'Iniciar sesión';
  }
});
