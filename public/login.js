// Also loaded on the register page, which has no demo logins.
const form = document.getElementById('login');

for (const button of document.querySelectorAll('[data-email]')) {
  button.addEventListener('click', () => {
    form.elements.email.value = button.dataset.email;
    form.elements.password.value = button.dataset.password;
    form.querySelector('.error')?.remove();
    form.querySelector('button').focus();
  });
}
