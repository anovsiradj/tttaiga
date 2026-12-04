<?php

use app\helpers\App;
use app\helpers\TaigaApiConfig;

require __DIR__ . '/../vendor/autoload.php';

App::$configDirs[] = __DIR__ . '/configs';

if (session_status() === PHP_SESSION_NONE) {
	session_start();
}

function tttaiga_is_authenticated(): bool
{
	return !empty($_SESSION['taiga_token']);
}

/**
 * SSoT URL redirect ke login (server-side).
 * Idempotent: target yang sudah login.php tidak dibawa redirect param (anti-loop).
 */
function tttaiga_login_url(?string $returnUri = null): string
{
	$returnUri = trim((string) ($returnUri ?? ($_SERVER['REQUEST_URI'] ?? '')));
	$path = (string) parse_url($returnUri, PHP_URL_PATH);

	if ($returnUri === '' || basename($path) === 'login.php') {
		return 'login.php';
	}

	return 'login.php?redirect=' . urlencode($returnUri);
}

/**
 * Return-URI dari header Referer (dipakai api.php: XHR tidak punya REQUEST_URI halaman).
 */
function tttaiga_referer_return_uri(): string
{
	$referer = trim((string) ($_SERVER['HTTP_REFERER'] ?? ''));
	if ($referer === '') {
		return '';
	}

	$parts = parse_url($referer);
	$path = (string) ($parts['path'] ?? '');
	if ($path === '') {
		return '';
	}

	if (!empty($parts['query'])) {
		$path .= '?' . $parts['query'];
	}

	return $path;
}

function tttaiga_require_auth(): void
{
	if (tttaiga_is_authenticated()) {
		return;
	}

	header('Location: ' . tttaiga_login_url());
	exit;
}

/**
 * 401 untuk XHR api.php: tetap JSON + Location header (SSoT sama dgn require_auth).
 * XHR tidak mengikuti Location pada non-3xx, jadi JS yang mengeksekusi navigasi.
 */
function tttaiga_json_unauthorized(string $returnUri = ''): void
{
	$location = tttaiga_login_url($returnUri);

	// Location HARUS dikirim sebelum http_response_code: kal tidak,
	// SAPI Apache memaksa status jadi 302 → XHR ikuti redirect ke HTML login (flow rusak).
	header('Location: ' . $location);
	header('Content-Type: application/json');
	http_response_code(401);
	echo json_encode(['error' => 'Session expired', 'redirect' => $location]);
	exit;
}

function tttaiga_json_error(int $statusCode, string $message): void
{
	http_response_code($statusCode);
	header('Content-Type: application/json');
	echo json_encode(['error' => $message]);
	exit;
}

function tttaiga_allowed_api_urls(array $config): array
{
	return TaigaApiConfig::allowedUrls($config);
}

function tttaiga_resolve_api_url(array $config, ?string $requestedUrl = null, ?string $sessionUrl = null): ?string
{
	return TaigaApiConfig::resolveUrl($config, $requestedUrl, $sessionUrl);
}

$scriptName = basename($_SERVER['SCRIPT_NAME'] ?? '');
if (PHP_SAPI !== 'cli' && !in_array($scriptName, ['login.php', 'api.php'], true)) {
	tttaiga_require_auth();
}
