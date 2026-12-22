// Shows problems next to each field before the form is sent. The server checks everything again.
// These match the rules set in app/Providers/AppServiceProvider.php.
const RULES = {
  length: (value) => [...value].length >= 8,
  case: (value) => /\p{Ll}/u.test(value) && /\p{Lu}/u.test(value),
  number: (value) => /\p{N}/u.test(value),
  symbol: (value) => /[\p{Z}\p{S}\p{P}]/u.test(value),
};

function problem(input) {
  const value = input.type === 'password' ? input.value : input.value.trim();
  const other = (name) => input.form.elements[name].value;
  if (!value) return input.required ? 'Fill in this field.' : '';
  if (input.type === 'email' && (input.validity.typeMismatch || !/@[^@\s]+\.[^@\s.]+$/.test(value))) {
    return 'Enter a full email address, such as name@example.com.';
  }
  if ('code' in input.dataset && !/^\d{6}$/.test(value.replace(/\s/g, ''))) return 'The code has 6 digits.';
  if ('rules' in input.dataset && !Object.values(RULES).every((passes) => passes(value))) {
    return 'The password must meet every rule in the list.';
  }
  if (input.dataset.different && value === other(input.dataset.different)) {
    return 'Choose a password that is different from your current one.';
  }
  if (input.dataset.same && value !== other(input.dataset.same)) return 'The passwords do not match.';
  return '';
}

function show(input) {
  const message = problem(input);
  document.getElementById(`${input.id}-error`).textContent = message;
  if (message) input.setAttribute('aria-invalid', 'true');
  else input.removeAttribute('aria-invalid');
  return !message;
}

for (const form of document.querySelectorAll('form[data-validate]')) {
  const inputs = [...form.querySelectorAll('.field input')];
  form.noValidate = true;

  form.addEventListener('input', ({ target }) => {
    if ('rules' in target.dataset) {
      for (const item of form.querySelectorAll('[data-rule]')) {
        item.classList.toggle('met', RULES[item.dataset.rule](target.value));
      }
    }
    // Fields that are compared with this one may have become right or wrong too.
    for (const input of inputs) {
      const related = input === target || [input.dataset.same, input.dataset.different].includes(target.name);
      if (related && input.getAttribute('aria-invalid')) show(input);
    }
  });
  form.addEventListener('focusout', ({ target }) => {
    if (inputs.includes(target) && target.value && !target.getAttribute('aria-invalid')) show(target);
  });
  form.addEventListener('submit', (event) => {
    const wrong = inputs.filter((input) => !show(input));
    if (wrong.length) {
      event.preventDefault();
      wrong[0].focus();
    }
  });
}
