<?php
// Local preview of the admin page with the test fixtures, no CrowdSec needed:
//   php -S 127.0.0.1:8765 tests/preview.php
// Query options: ?lang=da, ?mode=agent, ?dark=1, ?tab=rules

function crowdsec_run(string ...$args): array
{
    $fixture = static function (string $name): string {
        return preg_replace_callback('/__NOW_(MINUS|PLUS)_(\d+)__/', static function (array $m): string {
            return gmdate('Y-m-d\TH:i:s', time() + ($m[1] === 'MINUS' ? -1 : 1) * (int) $m[2]) . 'Z';
        }, (string) file_get_contents(__DIR__ . '/fixtures/' . $name));
    };
    switch (implode(' ', $args)) {
        case 'services':
            return array(0, "crowdsec active\ncrowdsec-firewall-bouncer active\n", '');
        case 'info':
            return array(0, 'mode=' . ($_GET['mode'] ?? 'lapi') . "\nurl=http://10.0.0.3:8080\nversion=v1.8.2-rpm-pragmatic-amd64\n", '');
        case 'secret':
            return array(0, str_repeat('ab', 32), '');
        case 'hubtimer':
            return array(0, $fixture('hubtimer.txt'), '');
        case 'simulation':
            return array(0, $fixture('simulation.yaml'), '');
        case 'allowlist console-list':
            return array(0, $fixture('allowlist-console-list.json'), '');
    }
    if (in_array($args[0], array('allow-add', 'allow-remove'), true)) {
        return array(0, '', '');
    }
    $file = __DIR__ . '/fixtures/' . $args[0] . '.json';
    return is_file($file) ? array(0, $fixture($args[0] . '.json'), '') : array(1, '', 'no fixture for ' . $args[0]);
}

if (isset($_GET['lang'])) {
    putenv('LANGUAGE=' . $_GET['lang']);
}
putenv('QUERY_STRING=' . ($_SERVER['QUERY_STRING'] ?? ''));
putenv('POST=' . file_get_contents('php://input'));
putenv('USERNAME=admin');
putenv('REMOTE_ADDR=87.61.100.252');

ob_start();
include __DIR__ . '/../admin/index.html';
$page = preg_replace('/^#!.*\n/', '', (string) ob_get_clean());
$dark = !empty($_GET['dark']) ? ' data-mode="dark"' : '';
echo "<!doctype html><html$dark><head><meta charset=\"utf-8\"><meta name=\"viewport\" content=\"width=device-width, initial-scale=1\"><title>crowdsec_da preview</title>"
    . '<style>body{margin:0;background:' . ($dark ? '#18181b' : '#f3f4f6') . '}</style></head><body>' . $page . '</body></html>';
