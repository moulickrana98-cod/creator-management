// Also loaded on the other account pages, which have no demo logins.
const form = document.getElementById('login');

for (const button of document.querySelectorAll('[data-email]')) {
  button.addEventListener('click', () => {
    for (const name of ['email', 'password']) {
      form.elements[name].value = button.dataset[name];
      // Lets validate.js clear any message on the field.
      form.elements[name].dispatchEvent(new Event('input', { bubbles: true }));
    }
    form.querySelector('button').focus();
  });
}
