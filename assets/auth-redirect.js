// --- Auth Redirect (SSoT) ---
// Satu-satunya sumber logika redirect ke login.php dengan return-URL.
// Dipakai: guard inline *.php, guard app-*.js, 401 handler (taiga-core), logout.

function tttaigaCurrentReturnUrl() {
	return window.location.pathname + window.location.search + window.location.hash;
}

function tttaigaLoginUrl(returnUrl) {
	const target = String(returnUrl || tttaigaCurrentReturnUrl()).trim();
	const path = target.split('?')[0].split('#')[0];

	// idempotent: sudah di login.php → jangan bawa redirect param (anti-loop)
	if (target === '' || path.endsWith('login.php')) {
		return 'login.php';
	}

	return 'login.php?redirect=' + encodeURIComponent(target);
}

function tttaigaAuthRedirect(returnUrl) {
	if (window.location.pathname.endsWith('login.php')) {
		return;
	}

	window.location.href = tttaigaLoginUrl(returnUrl);
}

$(document).ready(function () {
	// 401 dari api.php: pakai Location header server (SSoT PHP, dibangun dari Referer),
	// fallback ke return-URL client-side.
	$(document).ajaxError(function (_event, xhr, settings) {
		const url = settings && settings.url ? String(settings.url) : '';
		if (xhr.status !== 401 || url.indexOf('api.php') === -1) return;
		if (window.location.pathname.endsWith('login.php')) return;

		const serverLocation = xhr.getResponseHeader && xhr.getResponseHeader('Location');
		if (serverLocation) {
			window.location.href = new URL(serverLocation, window.location.href).href;
			return;
		}

		tttaigaAuthRedirect();
	});

	$('#logoutBtn').on('click', function () {
		$.post('login.php', { action: 'logout' }).always(function () {
			tttaigaAuthRedirect();
		});
	});
});