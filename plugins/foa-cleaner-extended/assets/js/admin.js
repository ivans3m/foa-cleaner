/**
 * FoA Cleaner Extended — CV Page Builder modal, upload, publish & delete actions.
 */
(function () {
	'use strict';

	var config = window.foaCleanerExtAdmin || {};
	var labels = config.labels || {};

	var cvModal = document.getElementById('foa-cv-upload-modal');
	var cvForm = document.querySelector('[data-foa-cv-upload-form]');
	var cvModalTitle = document.querySelector('[data-foa-cv-modal-title]');
	var cvSlugField = document.querySelector('[data-foa-cv-slug-field]');
	var cvKeepPdfField = document.querySelector('[data-foa-cv-keep-pdf-field]');
	var cvModalMsg = document.querySelector('[data-foa-cv-modal-message]');
	var cvPanelMsg = document.querySelector('[data-foa-cv-panel-message]');

	function openCvModal(mode) {
		if (!cvModal || !cvForm) {
			return;
		}
		var isUpdate = mode === 'update';
		cvForm.setAttribute('data-mode', isUpdate ? 'update' : 'create');
		cvForm.reset();
		setCvMsg(cvModalMsg, '', false);

		if (cvModalTitle) {
			cvModalTitle.textContent = isUpdate
				? (labels.cvUpdateTitle || 'Update CV Page from Markdown')
				: (labels.cvCreateTitle || 'Create CV Page from Markdown');
		}
		if (cvSlugField) {
			cvSlugField.hidden = isUpdate;
		}
		if (cvKeepPdfField) {
			cvKeepPdfField.hidden = !isUpdate;
		}
		var submitBtn = cvForm.querySelector('[data-foa-cv-submit]');
		if (submitBtn) {
			submitBtn.disabled = false;
			submitBtn.textContent = isUpdate
				? (labels.cvUpdateSubmit || 'Update CV Page')
				: (labels.cvCreateSubmit || 'Create Draft CV Page');
		}
		cvModal.showModal();
	}

	function setCvMsg(el, text, isError) {
		if (!el) {
			return;
		}
		el.textContent = text || '';
		el.classList.toggle('is-error', Boolean(isError));
	}

	if (cvModal) {
		cvModal.addEventListener('click', function (event) {
			if (event.target === cvModal) {
				cvModal.close();
			}
		});
	}

	document.addEventListener('click', function (event) {
		if (!(event.target instanceof Element)) {
			return;
		}

		if (event.target.closest('[data-foa-cv-open-modal]') && cvModal) {
			openCvModal('create');
			return;
		}

		if (event.target.closest('[data-foa-cv-open-update-modal]') && cvModal) {
			openCvModal('update');
			return;
		}

		if (event.target.closest('[data-foa-cv-close-modal]') && cvModal) {
			cvModal.close();
			return;
		}

		var publishBtn = event.target.closest('[data-foa-cv-publish]');
		if (publishBtn) {
			var pubId = publishBtn.getAttribute('data-page-id');
			if (!pubId || !config.ajaxUrl || !config.cvNonce) {
				return;
			}
			publishBtn.disabled = true;
			publishBtn.textContent = labels.cvPublishing || 'Publishing…';
			setCvMsg(cvPanelMsg, '', false);

			var pubBody = new URLSearchParams();
			pubBody.set('action', 'foa_cleaner_ext_publish_cv_page');
			pubBody.set('nonce', config.cvNonce);
			pubBody.set('page_id', pubId);

			fetch(config.ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
				body: pubBody.toString()
			})
				.then(function (res) { return res.json(); })
				.then(function (json) {
					if (json && json.success) {
						var badge = document.querySelector('[data-foa-cv-status-badge]');
						if (badge) {
							badge.classList.remove('is-draft');
							badge.classList.add('is-active');
							badge.textContent = labels.cvPublished || 'Published';
						}
						var viewLink = document.querySelector('[data-foa-cv-view-link]');
						if (viewLink && json.data && json.data.viewUrl) {
							viewLink.setAttribute('href', json.data.viewUrl);
							viewLink.textContent = labels.cvView || 'View';
						}
						publishBtn.remove();
						return;
					}
					publishBtn.disabled = false;
					publishBtn.textContent = labels.cvPublish || 'Publish';
					setCvMsg(cvPanelMsg, (json && json.data && json.data.message) || labels.cvPublishError || 'Could not publish.', true);
				})
				.catch(function () {
					publishBtn.disabled = false;
					publishBtn.textContent = labels.cvPublish || 'Publish';
					setCvMsg(cvPanelMsg, labels.cvPublishError || 'Could not publish.', true);
				});
			return;
		}

		var deleteBtn = event.target.closest('[data-foa-cv-delete]');
		if (deleteBtn) {
			var delId = deleteBtn.getAttribute('data-page-id');
			if (!delId || !config.ajaxUrl || !config.cvNonce) {
				return;
			}
			if (!window.confirm(labels.cvDeleteConfirm || 'Move this CV page to Trash?')) {
				return;
			}

			deleteBtn.disabled = true;
			deleteBtn.textContent = labels.cvDeleting || 'Moving to Trash…';
			setCvMsg(cvPanelMsg, '', false);

			var delBody = new URLSearchParams();
			delBody.set('action', 'foa_cleaner_ext_delete_cv_page');
			delBody.set('nonce', config.cvNonce);
			delBody.set('page_id', delId);

			fetch(config.ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
				body: delBody.toString()
			})
				.then(function (res) { return res.json(); })
				.then(function (json) {
					if (json && json.success) {
						window.location.reload();
						return;
					}
					deleteBtn.disabled = false;
					deleteBtn.textContent = labels.cvDelete || 'Delete';
					setCvMsg(cvPanelMsg, (json && json.data && json.data.message) || labels.cvDeleteError || 'Could not delete.', true);
				})
				.catch(function () {
					deleteBtn.disabled = false;
					deleteBtn.textContent = labels.cvDelete || 'Delete';
					setCvMsg(cvPanelMsg, labels.cvDeleteError || 'Could not delete.', true);
				});
		}
	});

	if (cvForm) {
		cvForm.addEventListener('submit', function (event) {
			event.preventDefault();
			if (!config.ajaxUrl || !config.cvNonce) {
				return;
			}

			var isUpdate = cvForm.getAttribute('data-mode') === 'update';
			var submitBtn = cvForm.querySelector('[data-foa-cv-submit]');
			var formData = new FormData(cvForm);
			formData.append('action', isUpdate ? 'foa_cleaner_ext_update_cv_page' : 'foa_cleaner_ext_create_cv_page');
			formData.append('nonce', config.cvNonce);

			if (submitBtn) {
				submitBtn.disabled = true;
				submitBtn.textContent = isUpdate
					? (labels.cvUpdating || 'Updating CV…')
					: (labels.cvCreating || 'Creating Draft…');
			}
			setCvMsg(cvModalMsg, '', false);

			fetch(config.ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				body: formData
			})
				.then(function (res) { return res.json(); })
				.then(function (json) {
					if (json && json.success) {
						if (cvModal) {
							cvModal.close();
						}
						window.location.reload();
						return;
					}
					if (submitBtn) {
						submitBtn.disabled = false;
						submitBtn.textContent = isUpdate
							? (labels.cvUpdateSubmit || 'Update CV Page')
							: (labels.cvCreateSubmit || 'Create Draft CV Page');
					}
					var fallbackErr = isUpdate
						? (labels.cvUpdateError || 'Update failed.')
						: (labels.cvCreateError || 'Upload failed.');
					setCvMsg(cvModalMsg, (json && json.data && json.data.message) || fallbackErr, true);
				})
				.catch(function () {
					if (submitBtn) {
						submitBtn.disabled = false;
						submitBtn.textContent = isUpdate
							? (labels.cvUpdateSubmit || 'Update CV Page')
							: (labels.cvCreateSubmit || 'Create Draft CV Page');
					}
					var fallbackErr = isUpdate
						? (labels.cvUpdateError || 'Update failed.')
						: (labels.cvCreateError || 'Upload failed.');
					setCvMsg(cvModalMsg, fallbackErr, true);
				});
		});
	}
})();
