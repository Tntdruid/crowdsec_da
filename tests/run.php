<?php
// Renders admin/index.html against canned cscli output and checks the result.
//   php tests/run.php

$GLOBALS['fake'] = array();
$GLOBALS['calls'] = array();

function crowdsec_run(string $command): array
{
    $GLOBALS['calls'][] = $command;
    return $GLOBALS['fake'][$command] ?? array(2, '', 'unexpected command ' . $command);
}

require __DIR__ . '/../lang.php';
require __DIR__ . '/../lib.php';

$failures = 0;
function check(bool $ok, string $what): void
{
    global $failures;
    echo ($ok ? 'ok   ' : 'FAIL ') . $what . "\n";
    if (!$ok) {
        $failures++;
    }
}

function fixture(string $name): string
{
    return preg_replace_callback('/__NOW_MINUS_(\d+)__/', static function (array $m): string {
        return gmdate('Y-m-d\TH:i:s', time() - (int) $m[1]) . '.123456789Z';
    }, (string) file_get_contents(__DIR__ . '/fixtures/' . $name));
}

function render(): string
{
    ob_start();
    include __DIR__ . '/../admin/index.html';
    $html = (string) ob_get_clean();
    // include does not strip the shebang line the way the CLI does.
    return preg_replace('/^#!.*\n/', '', $html);
}

function lapi_fake(): array
{
    return array(
        'services' => array(0, "crowdsec active\ncrowdsec-firewall-bouncer failed\n", ''),
        'info' => array(0, "mode=lapi\nurl=http://10.0.0.3:8080\nversion=v1.6.8-rpm\n", ''),
        'machines' => array(0, fixture('machines.json'), ''),
        'bouncers' => array(0, fixture('bouncers.json'), ''),
        'decisions' => array(0, fixture('decisions.json'), ''),
        'alerts' => array(0, fixture('alerts.json'), ''),
    );
}

$t = crowdsec_language();

// --- helpers ---------------------------------------------------------------
check(crowdsec_duration_seconds('3h50m12.123456s') === 13812, 'duration with fractional seconds');
check(crowdsec_duration_seconds('167h59m1s') === 604741, 'duration over a week');
check(crowdsec_duration_seconds('45s') === 45 && crowdsec_duration_seconds('12m') === 720, 'duration seconds/minutes only');
check(crowdsec_duration_seconds('-2s') === -2, 'negative (expired) duration');
check(crowdsec_duration_seconds('') === null && crowdsec_duration_seconds(null) === null, 'empty duration is null');
check(crowdsec_format_seconds(604741, $t) === '6d 23h', 'format days+hours');
check(crowdsec_format_seconds(13812, $t) === '3h 50m', 'format hours+minutes');
check(crowdsec_format_seconds(-5, $t) === $t['expired'], 'format expired');
check(crowdsec_time('0001-01-01T00:00:00Z') === null, 'zero time is never');
check(crowdsec_time('2026-11-28T13:57:18.123456789+01:00') === strtotime('2026-11-28T12:57:18Z'), 'nanosecond timestamp with offset');
check(crowdsec_freshness(time() - 30) === 'up' && crowdsec_freshness(time() - 1000) === 'warn' && crowdsec_freshness(null) === 'down', 'freshness levels');
check(crowdsec_lines("mode=agent\nurl=http://x:8080=y\n", '=') === array('mode' => 'agent', 'url' => 'http://x:8080=y'), 'key=value parsing keeps = in values');

// --- LAPI host ---------------------------------------------------------------
$GLOBALS['fake'] = lapi_fake();
$html = render();
check(strpos($html, 'heimdall') !== false && strpos($html, 'fw-heimdall') !== false, 'lists machines and bouncers');
check(strpos($html, '198.51.100.7') !== false && strpos($html, '3h 50m') !== false, 'lists a decision with remaining time');
check(strpos($html, 'manual &lt;b&gt;ban&lt;/b&gt;') !== false && strpos($html, '<b>ban</b>') === false, 'escapes cscli strings');
check(strpos($html, $t['not_validated']) !== false, 'flags an unvalidated machine');
check(strpos($html, $t['revoked']) !== false, 'flags a revoked bouncer');
check(strpos($html, $t['state_failed']) !== false, 'shows a failed service');
check(strpos($html, 'crowdsecurity/exim-spam') !== false && substr_count($html, '>' . $t['simulated'] . '<') === 2, 'marks simulated decisions and alerts');
check(preg_match('#' . preg_quote($t['summary_bans'], '#') . '</p><p class="cs-card__value">1<#', $html) === 1, 'simulated bans are not counted as active');
check(strpos($html, 'v1.6.8-rpm') !== false, 'shows the CrowdSec version');
// Regression (1.1): IPs wrapped mid-address and long machine IDs widened the tables.
check(preg_match_all('#<td class="cs-ip"><code>#', $html) === 3 + 2 + 2 + 2, 'every IP cell is marked no-wrap');
check(strpos($html, '<td><code>') === false, 'no IP cell left without the no-wrap class');
$long_id = '14c0c77393a4468d928828ce5f46bf3dOplwYWmqNxOzv4Am';
check(strpos($html, '<span class="cs-trunc" title="' . $long_id . '">' . $long_id . '</span>') !== false, 'long machine IDs are truncated with the full name as tooltip');

// --- agent host --------------------------------------------------------------
$GLOBALS['fake'] = lapi_fake();
$GLOBALS['fake']['info'] = array(0, "mode=agent\nurl=http://10.0.0.3:8080\nversion=v1.6.8\n", '');
$GLOBALS['calls'] = array();
$html = render();
check(!in_array('machines', $GLOBALS['calls'], true) && !in_array('bouncers', $GLOBALS['calls'], true), 'agent does not query its stale machine/bouncer lists');
check(strpos($html, $t['intro_agent']) !== false && strpos($html, 'http://10.0.0.3:8080') !== false, 'agent shows the LAPI it reports to');
check(strpos($html, '198.51.100.7') !== false, 'agent still shows decisions from the LAPI');

// --- empty lists and errors ----------------------------------------------------
$GLOBALS['fake'] = lapi_fake();
$GLOBALS['fake']['decisions'] = array(0, "null\n", '');
$GLOBALS['fake']['alerts'] = array(1, '', 'level=fatal msg="incorrect Username or Password"');
$html = render();
check(strpos($html, $t['none_decisions']) !== false, 'cscli "null" means no decisions');
check(strpos($html, 'incorrect Username or Password') !== false, 'shows a cscli error');

$GLOBALS['fake'] = array('services' => array(1, '', 'sudo: a password is required'));
$GLOBALS['calls'] = array();
$html = render();
check(strpos($html, $t['setup_title']) !== false && strpos($html, 'a password is required') !== false, 'missing sudo rule shows setup hint');
check($GLOBALS['calls'] === array('services'), 'stops after the setup error');

// --- strings ---------------------------------------------------------------------
foreach (array('en' => 'en', 'da' => 'da') as $code) {
    $_SERVER['LANGUAGE'] = $code;
    $strings = crowdsec_language();
    $bad = array_filter($strings, static function (string $s): bool {
        return preg_match('/[^\x{00}-\x{FF}]/u', $s) !== 0;
    });
    check(!$bad, "$code strings are Latin-1 only");
    check(array_keys($strings) === array_keys($t), "$code has the same keys as the default");
}

echo $failures === 0 ? "\nAll tests passed.\n" : "\n$failures test(s) failed.\n";
exit($failures === 0 ? 0 : 1);
