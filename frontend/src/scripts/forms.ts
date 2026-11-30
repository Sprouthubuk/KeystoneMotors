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
    await shrinkPhotos(data);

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

/**
 * Phone photos are often 3–8 MB each. Resize them in the browser to a sensible
 * size before upload so the form stays quick on mobile data. Anything the
 * browser can't decode (e.g. HEIC on some browsers) is sent as it is.
 */
async function shrinkPhotos(data: FormData, max = 2000) {
  const files = data.getAll('photos[]').filter((f): f is File => f instanceof File && f.size > 0);
  if (!files.length || typeof createImageBitmap !== 'function') return;
  data.delete('photos[]');
  for (const file of files.slice(0, 10)) {
    let out: Blob = file;
    if (file.type.startsWith('image/') && file.size > 600_000) {
      try {
        const img = await createImageBitmap(file, { imageOrientation: 'from-image' } as ImageBitmapOptions);
        const scale = Math.min(1, max / Math.max(img.width, img.height));
        const canvas = document.createElement('canvas');
        canvas.width = Math.round(img.width * scale);
        canvas.height = Math.round(img.height * scale);
        canvas.getContext('2d')!.drawImage(img, 0, 0, canvas.width, canvas.height);
        img.close();
        const blob = await new Promise<Blob | null>((r) => canvas.toBlob(r, 'image/jpeg', 0.85));
        if (blob && blob.size < file.size) out = blob;
      } catch {
        /* keep the original */
      }
    }
    const name = out === file ? file.name : file.name.replace(/\.[^.]+$/, '') + '.jpg';
    data.append('photos[]', out, name);
  }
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
