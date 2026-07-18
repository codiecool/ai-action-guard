/**
 * AI Action Guard admin UI.
 */
(function () {
	'use strict';

	document.addEventListener('click', function (event) {
		var link = event.target.closest('a.aag-btn--primary[href*="aag_approve"], a.aag-btn--ghost[href*="aag_reject"], a.aag-btn[href*="aag_undo"]');
		if (!link) {
			return;
		}
		var isUndo = link.href.indexOf('aag_undo') !== -1;
		var message = isUndo ? 'Undo this approved action?' : 'Confirm this decision?';
		if (!window.confirm(message)) {
			event.preventDefault();
		}
	});

	// Keep segmented control active class in sync while changing radios.
	document.querySelectorAll('.aag-seg').forEach(function (group) {
		group.addEventListener('change', function (event) {
			if (!event.target.matches('input[type="radio"]')) {
				return;
			}
			group.querySelectorAll('.aag-seg__opt').forEach(function (opt) {
				opt.classList.toggle('is-active', opt.contains(event.target));
			});
		});
	});
})();
