/**
 * Any <form data-api-form="/enquiries"> posts to the Laravel API and shows the result
 * in its [data-status] box. Validation errors appear under the matching field.
 */
function bind(form: HTMLFormElement) {
  if (form.dataset.bound) return;
  form.dataset.bound = '1';
  const started = Date.now();

  form.addEventListener('submit', async (ev) => {
    ev.preventDefault();
    const api = document.body.dataset.api;
    const endpoint = form.dataset.apiForm!;
    const status = form.querySelector<HTMLElement>('[data-status]');
    const button = form.querySelector<HTMLButtonElement>('button[type="submit"]');
    form.querySelectorAll('.field-error').forEach((n) => n.remove());
    form.querySelectorAll('[aria-invalid]').forEach((n) => n.removeAttribute('aria-invalid'));

    const data = new FormData(form);
    data.set('_t', String(started));
    const label = button?.innerHTML;
    if (button) {
      button.disabled = true;
      button.textContent = 'Sending…';
    }

    try {
      const res = await fetch(`${api}${endpoint}`, { method: 'POST', body: data, headers: { Accept: 'application/json' } });
      const body = await res.json().catch(() => ({}));
      if (res.ok) {
        form.reset();
        form.dispatchEvent(new CustomEvent('form:sent'));
        show(status, 'ok', form.dataset.success || body.message || "Thanks, we'll be in touch shortly.");
      } else if (res.status === 422 && body.errors) {
        let first: HTMLElement | null = null;
        for (const [name, msgs] of Object.entries<string[]>(body.errors)) {
          const key = name.replace(/\.\d+$/, '');
          const input = form.querySelector<HTMLElement>(`[name="${key}"], [name="${key}[]"]`);
          if (!input) continue;
          input.setAttribute('aria-invalid', 'true');
          const err = document.createElement('span');
          err.className = 'field-error';
          err.textContent = msgs[0].replace(/ when [a-z ]+ is not present/, '');
          (input.closest('.field') ?? input.parentElement)?.appendChild(err);
          first ??= input;
        }
        show(status, 'error', 'Please check the highlighted fields.');
        first?.focus();
      } else if (res.status === 429) {
        show(status, 'error', 'Too many messages sent from here. Please try again in a few minutes, or give us a call.');
      } else {
        throw new Error();
      }
    } catch {
      show(status, 'error', "Your message didn't send. Check your connection and try again, or give us a call.");
    } finally {
      if (button) {
        button.disabled = false;
        button.innerHTML = label ?? 'Send';
      }
    }
  });
}

function show(el: HTMLElement | null, state: 'ok' | 'error', text: string) {
  if (!el) return;
  el.dataset.state = state;
  el.textContent = text;
  el.setAttribute('role', state === 'error' ? 'alert' : 'status');
}

document.addEventListener('astro:page-load', () => {
  document.querySelectorAll<HTMLFormElement>('form[data-api-form]').forEach(bind);
});
