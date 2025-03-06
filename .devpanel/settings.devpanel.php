<?php

/**
 * @file
 * DevPanel Drupal settings overrides.
 */

use Symfony\Component\HttpFoundation\Request;

$databases['default']['default']['database'] = getenv('DB_NAME');
$databases['default']['default']['username'] = getenv('DB_USER');
$databases['default']['default']['password'] = getenv('DB_PASSWORD');
$databases['default']['default']['host'] = getenv('DB_HOST');
$databases['default']['default']['port'] = getenv('DB_PORT');
$databases['default']['default']['driver'] = getenv('DB_DRIVER');
$databases['default']['default']['isolation_level'] = 'READ COMMITTED';
if (empty($settings['hash_salt'])) {
  $settings['hash_salt'] = hash('sha256', serialize($databases));
}
$settings['config_sync_directory'] ??= '../config/sync';
$settings['file_private_path'] ??= $app_root . '/../private';
$realpath = realpath($settings['file_private_path']);
if (!empty($realpath)) {
  $settings['file_private_path'] = $realpath;
}
// If the site does not restrict hosts, trust all of them so that custom domains
// work. Otherwise, add the DevPanel hostname to the patterns the site defines.
if (empty($settings['trusted_host_patterns'])) {
  // This is not a security risk: settings.php only includes this file when
  // DP_APP_ID is defined, so it only applies to sites running on DevPanel.
  // Patterns must be defined before this file is included to be detected here.
  // To restrict hosts later, such as in settings.local.php, replace the whole
  // array instead of appending to it, or this pattern will still match any host.
  $settings['trusted_host_patterns'][] = '.*';
}
elseif (!empty(getenv('DP_HOSTNAME'))) {
  $settings['trusted_host_patterns'][] = '^' . preg_quote(getenv('DP_HOSTNAME')) . '$';
}
$settings['enable_html5_validation'] = FALSE;

if (PHP_SAPI === 'cli' && (get_included_files()[0] ?? '') === __DIR__ . '/warm') {
  $settings['container_yamls'][] = __DIR__ . '/warm.services.yml';
}

// When running in a development container, trust reverse proxy headers.
if (getenv('DRUPALFORGE_DEVCONTAINER') && isset($_SERVER['HTTP_X_FORWARDED_HOST'], $_SERVER['REMOTE_ADDR'])) {
  $settings['reverse_proxy'] = TRUE;
  $settings['reverse_proxy_addresses'] = [$_SERVER['REMOTE_ADDR']];
  $settings['reverse_proxy_trusted_headers'] =
    Request::HEADER_X_FORWARDED_HOST |
    Request::HEADER_X_FORWARDED_PROTO |
    Request::HEADER_X_FORWARDED_PORT;
}
