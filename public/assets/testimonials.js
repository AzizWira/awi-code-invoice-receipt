import { openUpload, webp } from './testimonial-images.js?v=4';

document.querySelectorAll('[data-testimonial-editor]').forEach(form => {
  const file = form.querySelector('[data-photo-input]');
  const tools = form.querySelector('[data-photo-tools]');
  const savedPhoto = form.dataset.existingPhoto;
  const toolButtons = tools.querySelectorAll('[data-tool]');
  const loading = form.querySelector('[data-photo-loading]');
  const retry = form.querySelector('[data-photo-retry]');
  const help = form.querySelector('[data-photo-help]');
  const message = form.querySelector('[data-editor-message]');
  const save = form.querySelector('[type=submit]');
  const crop = form.querySelector('[data-photo-crop]');
  const cropSettings = form.querySelector('[data-crop-sides]');
  const cropInputs = Object.fromEntries([...cropSettings.querySelectorAll('input')].map(input => [input.dataset.cropSide, input]));
  const undo = form.querySelector('[data-photo-undo]');
  const drawing = form.querySelector('canvas');
  const view = drawing.getContext('2d', { alpha: false });
  const photo = document.createElement('canvas');
  const surface = photo.getContext('2d', { alpha: false });
  const undoStack = [];
  const instructions = {
    crop: 'Atur jumlah piksel yang dibuang dari tiap sisi, lalu terapkan potongan.',
    pen: 'Coret bagian sensitif dengan garis hitam tebal.',
    blur: 'Tarik kotak pada bagian yang ingin dikaburkan.',
    cover: 'Tarik kotak untuk menutup data sensitif sepenuhnya.',
  };
  let editMode = null;
  let drag = null;
  let selection = null;
  let imageLoaded = false;
  let uploadNeeded = false;
  let busy = false;

  form.querySelectorAll('[data-copy]').forEach(box => {
    const custom = form.querySelector('[data-custom="' + box.dataset.copy + '"]');
    const source = form.querySelector('[data-source="' + box.dataset.copy + '"]');
    const toggle = () => {
      custom.hidden = box.checked;
      custom.querySelector('input, textarea').disabled = box.checked;
      source.hidden = !box.checked;
    };
    box.addEventListener('change', toggle);
    toggle();
  });

  function status(text = '') {
    message.textContent = text;
    message.hidden = !text;
  }

  function syncCropSliders() {
    const { top, bottom, left, right } = cropInputs;
    top.max = photo.height - bottom.valueAsNumber - 20;
    bottom.max = photo.height - top.valueAsNumber - 20;
    left.max = photo.width - right.valueAsNumber - 20;
    right.max = photo.width - left.valueAsNumber - 20;
    Object.values(cropInputs).forEach(input => {
      const label = input.value + ' px';
      input.nextElementSibling.value = label;
      input.setAttribute('aria-valuetext', label);
    });
  }

  function resetCrop() {
    Object.values(cropInputs).forEach(input => { input.value = '0'; });
    syncCropSliders();
  }

  function hasCrop() {
    return Object.values(cropInputs).some(input => input.valueAsNumber > 0);
  }

  function cropFrame() {
    const { top, bottom, left, right } = cropInputs;
    return {
      x: left.valueAsNumber,
      y: top.valueAsNumber,
      width: photo.width - left.valueAsNumber - right.valueAsNumber,
      height: photo.height - top.valueAsNumber - bottom.valueAsNumber,
    };
  }

  function setMode(mode) {
    editMode = mode;
    selection = null;
    resetCrop();
    form.toggleAttribute('data-drawing', mode !== null && mode !== 'crop');
    toolButtons.forEach(button => button.setAttribute('aria-pressed', String(button.dataset.tool === mode)));
    cropSettings.hidden = mode !== 'crop';
    crop.hidden = mode !== 'crop';
    help.hidden = mode === null;
    help.textContent = instructions[mode] ?? '';
    render();
  }

  function render() {
    if (drawing.width !== photo.width || drawing.height !== photo.height) {
      drawing.width = photo.width;
      drawing.height = photo.height;
    }
    view.drawImage(photo, 0, 0);
    const frame = editMode === 'crop' && hasCrop() ? cropFrame() : selection;
    if (frame) {
      const { x, y, width, height } = frame;
      if (editMode === 'crop') {
        view.fillStyle = 'rgba(0, 0, 0, 0.56)';
        view.fillRect(0, 0, drawing.width, y);
        view.fillRect(0, y + height, drawing.width, drawing.height - y - height);
        view.fillRect(0, y, x, height);
        view.fillRect(x + width, y, drawing.width - x - width, height);
      }
      view.strokeStyle = '#fff';
      view.lineWidth = Math.max(2, drawing.width / 160);
      view.setLineDash([view.lineWidth * 2, view.lineWidth]);
      view.strokeRect(x, y, width, height);
      view.setLineDash([]);
    }
    syncActions();
  }

  function syncActions() {
    const unavailable = busy || !imageLoaded || !!drag;
    toolButtons.forEach(button => { button.disabled = unavailable; });
    Object.values(cropInputs).forEach(input => { input.disabled = unavailable || editMode !== 'crop'; });
    crop.disabled = unavailable || editMode !== 'crop' || !hasCrop();
    undo.disabled = unavailable || !undoStack.length;
  }

  function remember() {
    const previous = document.createElement('canvas');
    previous.width = photo.width;
    previous.height = photo.height;
    previous.getContext('2d').drawImage(photo, 0, 0);
    undoStack.push({ previous, uploadNeeded });
    if (undoStack.length > 7) undoStack.shift();
  }

  function restore() {
    const { previous, uploadNeeded: dirty } = undoStack.pop();
    photo.width = previous.width;
    photo.height = previous.height;
    surface.drawImage(previous, 0, 0);
    uploadNeeded = dirty;
    selection = null;
    resetCrop();
    render();
  }

  async function openImage(source, needsUpload) {
    status();
    busy = true;
    save.disabled = true;
    file.disabled = true;
    if (retry) retry.hidden = true;
    tools.hidden = false;
    loading.hidden = false;
    syncActions();
    try {
      const image = await source();
      const scale = Math.min(1, 1800 / Math.max(image.naturalWidth, image.naturalHeight));
      const width = Math.round(image.naturalWidth * scale);
      const height = Math.round(image.naturalHeight * scale);
      if (width < 20 || height < 20) throw new Error('Foto terlalu kecil setelah disesuaikan.');
      photo.width = width;
      photo.height = height;
      surface.fillStyle = '#fff';
      surface.fillRect(0, 0, width, height);
      surface.drawImage(image, 0, 0, width, height);
      undoStack.length = 0;
      uploadNeeded = needsUpload;
      imageLoaded = true;
      drawing.hidden = false;
      setMode(null);
    } catch (error) {
      status(error instanceof Error ? error.message : 'Foto tidak dapat dibuka.');
      if (retry && !imageLoaded) retry.hidden = false;
      if (!savedPhoto && !imageLoaded) tools.hidden = true;
    } finally {
      busy = false;
      save.disabled = false;
      file.disabled = false;
      loading.hidden = true;
      syncActions();
    }
  }

  file.addEventListener('change', async () => {
    const selected = file.files[0];
    file.value = '';
    if (!selected || busy) return;
    await openImage(() => openUpload(selected, form), true);
  });

  function loadSavedPhoto() {
    return openImage(async () => {
      const image = new Image();
      image.src = savedPhoto;
      await image.decode().catch(() => { throw new Error('Foto tersimpan gagal dimuat. Coba muat ulang atau pilih foto pengganti.'); });
      return image;
    }, false);
  }
  retry?.addEventListener('click', loadSavedPhoto);

  toolButtons.forEach(button => button.addEventListener('click', () => {
    const mode = button.dataset.tool;
    setMode(editMode === mode ? null : mode);
  }));

  cropSettings.addEventListener('input', () => {
    syncCropSliders();
    render();
  });

  function position(event) {
    const bounds = drawing.getBoundingClientRect();
    return {
      x: Math.round(Math.max(0, Math.min(photo.width, (event.clientX - bounds.left) * photo.width / bounds.width))),
      y: Math.round(Math.max(0, Math.min(photo.height, (event.clientY - bounds.top) * photo.height / bounds.height))),
    };
  }

  function line(from, to) {
    surface.strokeStyle = '#101012';
    surface.lineWidth = Math.max(12, Math.round(photo.width * 0.029));
    surface.lineCap = 'round';
    surface.beginPath();
    surface.moveTo(from.x, from.y);
    surface.lineTo(to.x + (from.x === to.x && from.y === to.y ? 0.01 : 0), to.y);
    surface.stroke();
  }

  drawing.addEventListener('pointerdown', event => {
    if (busy || !imageLoaded || !editMode || editMode === 'crop' || drag || event.button !== 0) return;
    drawing.setPointerCapture(event.pointerId);
    const point = position(event);
    drag = { id: event.pointerId, start: point, last: point };
    selection = null;
    if (editMode === 'pen') {
      remember();
      line(point, point);
    }
    render();
  });

  function move(event) {
    const point = position(event);
    if (editMode === 'pen') {
      line(drag.last, point);
    } else {
      selection = {
        x: Math.min(point.x, drag.start.x),
        y: Math.min(point.y, drag.start.y),
        width: Math.abs(point.x - drag.start.x),
        height: Math.abs(point.y - drag.start.y),
      };
    }
    drag.last = point;
  }

  drawing.addEventListener('pointermove', event => {
    if (drag?.id !== event.pointerId) return;
    move(event);
    render();
  });

  drawing.addEventListener('pointerup', event => {
    if (drag?.id !== event.pointerId) return;
    move(event);
    drag = null;
    if (editMode === 'pen') uploadNeeded = true;
    if (editMode === 'blur' || editMode === 'cover') {
      const { x, y, width, height } = selection;
      if (width > 4 && height > 4) {
        remember();
        if (editMode === 'cover') {
          surface.fillStyle = '#101012';
          surface.fillRect(x, y, width, height);
        } else {
          const reduced = document.createElement('canvas');
          reduced.width = Math.max(1, Math.round(width / 28));
          reduced.height = Math.max(1, Math.round(height / 28));
          reduced.getContext('2d').drawImage(photo, x, y, width, height, 0, 0, reduced.width, reduced.height);
          surface.imageSmoothingEnabled = true;
          surface.drawImage(reduced, x, y, width, height);
        }
        uploadNeeded = true;
      }
      selection = null;
    }
    render();
  });

  drawing.addEventListener('pointercancel', event => {
    if (drag?.id !== event.pointerId) return;
    drag = null;
    selection = null;
    if (editMode === 'pen') restore();
    render();
  });

  crop.addEventListener('click', () => {
    if (crop.disabled) return;
    const { x, y, width, height } = cropFrame();
    remember();
    const previous = undoStack.at(-1).previous;
    photo.width = width;
    photo.height = height;
    surface.drawImage(previous, x, y, width, height, 0, 0, width, height);
    resetCrop();
    uploadNeeded = true;
    render();
  });

  undo.addEventListener('click', restore);

  form.addEventListener('submit', async event => {
    event.preventDefault();
    if (busy || drag) return;
    status();
    if (editMode === 'crop' && hasCrop()) {
      status('Terapkan potongan sebelum menyimpan atau pilih alat lain untuk membatalkannya.');
      return;
    }
    if (!imageLoaded && !savedPhoto) {
      status('Pilih foto testimoni terlebih dahulu.');
      file.focus();
      return;
    }

    busy = true;
    save.disabled = true;
    file.disabled = true;
    syncActions();
    let navigating = false;
    try {
      const payload = new FormData(form);
      form.querySelectorAll('[data-copy]').forEach(box => payload.set(box.name, box.checked ? '1' : '0'));
      payload.set('show_watermark', form.elements.show_watermark.checked ? '1' : '0');
      if (uploadNeeded) {
        payload.set('photo', await webp(photo), 'testimoni.webp');
      }
      const response = await fetch(form.action, { method: 'POST', body: payload, headers: { Accept: 'application/json' } });
      const result = await response.json().catch(() => ({}));
      if (!response.ok || !result.redirect) {
        const validation = Object.values(result.errors || {}).flat().join(' ');
        throw new Error(validation || (response.status === 419 ? 'Sesi berakhir. Muat ulang halaman dan masuk kembali.' : 'Testimoni gagal disimpan. Silakan coba lagi.'));
      }
      navigating = true;
      const target = new URL(result.redirect, location.href);
      if (target.origin === location.origin && target.pathname === location.pathname && target.search === location.search) {
        window.history.replaceState(null, '', target.href);
        location.reload();
      } else {
        location.assign(target.href);
      }
    } catch (error) {
      status(error instanceof Error ? error.message : 'Testimoni gagal disimpan. Silakan coba lagi.');
    } finally {
      busy = false;
      save.disabled = navigating;
      file.disabled = navigating;
      if (!navigating) syncActions();
    }
  });

  if (savedPhoto) {
    loadSavedPhoto();
  } else {
    save.disabled = false;
  }
});
