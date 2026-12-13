function decode(blob) {
  const url = URL.createObjectURL(blob);
  const image = new Image();
  image.src = url;
  return image.decode().then(() => image).finally(() => URL.revokeObjectURL(url));
}

export async function openUpload(file, form) {
  if (file.size > 15 * 1024 * 1024) throw new Error('Pilih gambar berukuran maksimal 15 MB.');

  try {
    return await decode(file);
  } catch {
    const data = new FormData();
    data.set('_token', form.querySelector('[name="_token"]').value);
    data.set('source', file);
    const response = await fetch(form.dataset.previewUrl, {
      method: 'POST',
      body: data,
      headers: { Accept: 'application/json' },
    });
    if (response.ok && response.headers.get('Content-Type')?.includes('image/webp')) {
      return decode(await response.blob());
    }
    const result = await response.json().catch(() => ({}));
    throw new Error(result.errors?.source?.[0] || 'Format gambar ini tidak dapat dibuka. Coba ekspor sebagai PNG, JPG, atau WebP.');
  }
}

export async function webp(canvas, quality = 0.9) {
  const blob = await new Promise(resolve => canvas.toBlob(resolve, 'image/webp', quality));
  if (!blob || blob.type !== 'image/webp') throw new Error('Browser ini tidak dapat membuat WebP. Coba browser terbaru.');
  if (blob.size > 1800 * 1024) throw new Error('Hasil edit terlalu besar. Potong gambar atau pilih file lain.');
  return blob;
}

const watermark = document.querySelector('[data-watermark-editor]');
if (watermark) {
  const input = watermark.querySelector('[data-watermark-file]');
  const error = watermark.querySelector('[data-watermark-error]');
  const button = watermark.querySelector('[type=submit]');
  const opacity = watermark.elements.opacity;
  const opacityValue = watermark.querySelector('[data-watermark-opacity]');
  const preview = document.querySelector('[data-watermark-preview]');
  const updatePreview = () => {
    opacityValue.value = opacity.value + '%';
    if (preview) preview.style.opacity = Number(opacity.value) / 100;
  };
  opacity.addEventListener('input', updatePreview);
  updatePreview();

  watermark.addEventListener('submit', async event => {
    event.preventDefault();
    if (button.disabled) return;
    button.disabled = true;
    error.hidden = true;
    let navigating = false;
    try {
      const data = new FormData(watermark);
      if (input.files[0]) {
        const image = await openUpload(input.files[0], watermark);
        const scale = Math.min(1, 1200 / Math.max(image.naturalWidth, image.naturalHeight));
        const canvas = document.createElement('canvas');
        canvas.width = Math.max(1, Math.round(image.naturalWidth * scale));
        canvas.height = Math.max(1, Math.round(image.naturalHeight * scale));
        canvas.getContext('2d').drawImage(image, 0, 0, canvas.width, canvas.height);
        data.set('photo', await webp(canvas, 0.95), 'watermark.webp');
      }
      const response = await fetch(watermark.action, { method: 'POST', body: data, headers: { Accept: 'application/json' } });
      const result = await response.json().catch(() => ({}));
      if (!response.ok || !result.redirect) {
        throw new Error(result.errors?.photo?.[0] || result.errors?.opacity?.[0] || 'Watermark gagal disimpan.');
      }
      navigating = true;
      location.assign(result.redirect);
    } catch (failure) {
      error.textContent = failure instanceof Error ? failure.message : 'Watermark gagal disimpan.';
      error.hidden = false;
    } finally {
      button.disabled = navigating;
    }
  });

  button.disabled = false;
}
