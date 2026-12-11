(() => {
	const photoInput = document.getElementById('photo');
	const photoPreview = document.getElementById('photo-preview');
	const photoPlaceholder = document.getElementById('photo-placeholder');
	const photoStatus = document.getElementById('photo-status');

	if (!photoInput || !photoPreview || !photoPlaceholder || !photoStatus) {
		return;
	}

	let currentObjectUrl = null;

	const resetPreview = () => {
		if (currentObjectUrl) {
			URL.revokeObjectURL(currentObjectUrl);
			currentObjectUrl = null;
		}

		photoPreview.hidden = true;
		photoPreview.removeAttribute('src');
		photoPreview.alt = '';
		photoPlaceholder.hidden = false;
		photoStatus.textContent = '';
		photoStatus.classList.remove('is-ok', 'is-warn');
	};

	photoInput.addEventListener('change', () => {
		const file = photoInput.files?.[0];

		if (!file) {
			resetPreview();
			return;
		}

		if (currentObjectUrl) {
			URL.revokeObjectURL(currentObjectUrl);
		}

		currentObjectUrl = URL.createObjectURL(file);
		photoPreview.src = currentObjectUrl;
		photoPreview.alt = file.name;
		photoPreview.hidden = false;
		photoPlaceholder.hidden = true;

		photoStatus.textContent = `Fichier sélectionné : ${file.name}`;
		photoStatus.classList.remove('is-warn');
		photoStatus.classList.add('is-ok');

		const img = new Image();
		img.onload = () => {
			if (img.naturalWidth !== 400 || img.naturalHeight !== 500) {
				photoStatus.textContent = `Attention : ${img.naturalWidth}×${img.naturalHeight} px (requis : 400×500 px)`;
				photoStatus.classList.remove('is-ok');
				photoStatus.classList.add('is-warn');
			}
		};
		img.src = currentObjectUrl;
	});
})();