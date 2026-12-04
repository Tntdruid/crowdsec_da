<?php
// Renders admin/index.html against canned cscli output and checks the result.
//   php tests/run.php

const TEST_SECRET = '0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef';

$GLOBALS['fake'] = array();
$GLOBALS['calls'] = array();

/** Stands in for sudo + crowdsec-da-helper; keyed by the joined arguments. */
function crowdsec_run(string ...$args): array
{
    $GLOBALS['calls'][] = $args;
    $key = implode(' ', $args);
    if (isset($GLOBALS['fake'][$key])) {
        return $GLOBALS['fake'][$key];
    }
    if ($args[0] === 'allow-add' || $args[0] === 'allow-remove') {
        return array(0, 'ok', '');
    }
    return array(2, '', 'unexpected command ' . $key);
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
    return preg_replace_callback('/__NOW_(MINUS|PLUS)_(\d+)__/', static function (array $m): string {
        $offset = $m[1] === 'MINUS' ? -(int) $m[2] : (int) $m[2];
        return gmdate('Y-m-d\TH:i:s', time() + $offset) . '.123456789Z';
    }, (string) file_get_contents(__DIR__ . '/fixtures/' . $name));
}

/** Renders the page; $post simulates a form submit the way DirectAdmin passes it. */
function render(array $post = array()): string
{
    putenv('POST=' . http_build_query($post));
    putenv('QUERY_STRING=');
    ob_start();
    include __DIR__ . '/../admin/index.html';
    $html = (string) ob_get_clean();
    putenv('POST=');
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
        'hub' => array(0, fixture('hub.json'), ''),
        'simulation' => array(0, fixture('simulation.yaml'), ''),
        'hubtimer' => array(0, fixture('hubtimer.txt'), ''),
        'allowlists' => array(0, fixture('allowlists.json'), ''),
        'allowlist console-list' => array(0, fixture('allowlist-console-list.json'), ''),
        'secret' => array(0, TEST_SECRET . "\n", ''),
    );
}

function calls_of(string $command): array
{
    return array_values(array_filter($GLOBALS['calls'], static function (array $c) use ($command): bool {
        return $c[0] === $command;
    }));
}

putenv('USERNAME=admin');
putenv('REMOTE_ADDR=87.61.100.252');
$token = hash_hmac('sha256', 'crowdsec_da|admin', TEST_SECRET);
$t = require __DIR__ . '/../lang/en.php';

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
foreach (array('192.0.2.1', '192.0.2.0/24', '2001:db8::1', '2001:db8::/32', '0.0.0.0/0') as $ok) {
    check(crowdsec_valid_target($ok), "valid target $ok");
}
foreach (array('', '192.0.2.1/33', '2001:db8::/129', '192.0.2.1/', '192.0.2.1/2/3', '1.2.3.4; rm -rf /', '-e', 'example.com', '192.0.2.1/0024') as $bad) {
    check(!crowdsec_valid_target($bad), 'invalid target ' . var_export($bad, true));
}

// --- simulation.yaml ---------------------------------------------------------
$sim = crowdsec_simulation("simulation: false\nexclusions:\n  - crowdsecurity/exim-spam\n  - \"crowdsecurity/dovecot-spam\" # quoted\n");
check($sim === array('global' => false, 'exclusions' => array('crowdsecurity/exim-spam', 'crowdsecurity/dovecot-spam')), 'reads simulation exclusions');
check(crowdsec_is_simulated('crowdsecurity/exim-spam', $sim) && !crowdsec_is_simulated('crowdsecurity/ssh-bf', $sim), 'exclusions are simulated when global is off');
$sim = crowdsec_simulation("simulation: true\nexclusions:\n- crowdsecurity/ssh-bf\n");
check(!crowdsec_is_simulated('crowdsecurity/ssh-bf', $sim) && crowdsec_is_simulated('crowdsecurity/exim-spam', $sim), 'exclusions are live when global is on');
check(crowdsec_simulation('') === array('global' => false, 'exclusions' => array()), 'missing simulation.yaml means nothing simulated');

// --- hub update timer ----------------------------------------------------------
$timer = crowdsec_hub_timer(fixture('hubtimer.txt'));
check($timer['state'] === 'up', 'active timer with a successful run is up');
check($timer['last'] === strtotime('2026-12-03T23:00:12Z') && $timer['next'] === strtotime('2026-12-04T23:02:03Z'), 'reads systemd timestamps with weekday and zone');
check(crowdsec_hub_timer(str_replace('ServiceResult=success', 'ServiceResult=exit-code', fixture('hubtimer.txt')))['state'] === 'down', 'a failed last run is down');
check(crowdsec_hub_timer(str_replace('ActiveState=active', 'ActiveState=inactive', fixture('hubtimer.txt')))['state'] === 'warn', 'a stopped timer is a warning');
$missing = crowdsec_hub_timer("LoadState=not-found\nActiveState=inactive\nLastTriggerUSec=n/a\nNextElapseUSecRealtime=\nServiceResult=success\n");
check($missing['state'] === 'missing' && $missing['last'] === null && $missing['next'] === null, 'no timer unit is missing, with no times');
check(crowdsec_hub_timer('')['state'] === 'missing', 'no systemctl output is missing');

// --- LAPI host ---------------------------------------------------------------
$GLOBALS['fake'] = lapi_fake();
$GLOBALS['calls'] = array();
$html = render();
check(strpos($html, 'heimdall') !== false && strpos($html, 'fw-heimdall') !== false, 'lists machines and bouncers');
check(strpos($html, '198.51.100.7') !== false && strpos($html, '3h 50m') !== false, 'lists a decision with remaining time');
check(strpos($html, 'manual &lt;b&gt;ban&lt;/b&gt;') !== false && strpos($html, '<b>ban</b>') === false, 'escapes cscli strings');
check(strpos($html, $t['not_validated']) !== false, 'flags an unvalidated machine');
check(strpos($html, $t['revoked']) !== false, 'flags a revoked bouncer');
check(strpos($html, $t['state_failed']) !== false, 'shows a failed service');
check(strpos($html, 'v1.6.8-rpm') !== false, 'shows the CrowdSec version');
check(preg_match('#<span>' . preg_quote($t['summary_bans'], '#') . '</span><strong>1</strong>#', $html) === 1, 'simulated bans are not counted as active');
check(preg_match('#id="cs-tab-overview"[^>]*aria-selected="true"#', $html) === 1 && preg_match('#id="cs-panel-overview"[^>]*hidden#', $html) === 0, 'overview tab is open by default');
check(preg_match('#id="cs-panel-allowlist"[^>]*hidden#', $html) === 1, 'other tabs start hidden');
check(!calls_of('allow-add') && !calls_of('allow-remove'), 'a plain page view changes nothing');

// Regression (1.1): IPs wrapped mid-address and long machine IDs widened the tables.
check(preg_match('#<td><code>(\d|[0-9a-f:]+:)#', $html) === 0, 'no IP cell without the no-wrap class');
$long_id = '14c0c77393a4468d928828ce5f46bf3dOplwYWmqNxOzv4Am';
check(strpos($html, '<span class="cs-trunc" title="' . $long_id . '">' . $long_id . '</span>') !== false, 'long machine IDs are truncated with the full name as tooltip');

// Allowlist tab
check(strpos($html, '87.61.100.252') !== false && strpos($html, 'hjemme (by admin)') !== false, 'lists allowlist entries');
check(strpos($html, '198.51.100.1') !== false, 'inspects a list whose items are not in the list output');
check(strpos($html, '&lt;b&gt;monitoring&lt;/b&gt;') !== false, 'escapes allowlist comments');
check(strpos($html, '1d 1h') !== false, 'shows when an entry expires');
check(substr_count($html, 'value="allow_remove"') === 2, 'console-managed entries have no remove button');
check(substr_count($html, 'name="token" value="' . $token . '"') === 3, 'every form carries the CSRF token');
check(strpos($html, 'data-fill="87.61.100.252"') !== false, 'offers the visitor IP');

// Rules tab
check(strpos($html, 'crowdsecurity/linux') !== false && strpos($html, 'crowdsecurity/sshd-logs') !== false, 'lists collections and parsers');
check(preg_match('#crowdsecurity/exim-spam</code>.*?</tr>#s', $html, $m) === 1 && strpos($m[0], 'cs-sim') !== false, 'simulated scenario is marked');
check(preg_match('#crowdsecurity/ssh-bf</code>.*?</tr>#s', $html, $m) === 1 && strpos($m[0], 'cs-sim') === false, 'live scenario is not marked');
check(strpos($html, $t['rules_tainted']) !== false && strpos($html, $t['rules_local']) !== false && strpos($html, $t['rules_update']) !== false, 'shows tainted, local and update tags');
check(strpos($html, '&lt;script&gt;alert(1)&lt;/script&gt;') !== false, 'escapes hub descriptions');
check(strpos($html, $t['rules_postoverflows']) === false, 'empty hub groups are left out');
check(substr_count($html, '<details class="cs-group"') === 3, 'each non-empty hub group is a collapsible block');
check(preg_match('#<details class="cs-group" open>\s*<summary>' . preg_quote($t['rules_collections'], '#') . ' #', $html) === 1 && substr_count($html, '<details class="cs-group" open>') === 1, 'only collections start open');
check(substr_count($html, 'data-flagged="1"') === 4 && substr_count($html, 'data-flagged="0"') === 2, 'simulated, tainted, local and outdated items are flagged');
check(preg_match('#id="cs-only-flagged"> [^<]*<span class="cs-count">4</span>#', $html) === 1, 'the only-flagged toggle shows the total');
check(strpos($html, sprintf($t['rules_flagged'], 3)) !== false && strpos($html, sprintf($t['rules_flagged'], 1)) !== false, 'each group summary counts its flagged items');
check(strpos($html, 'title="Detect ssh bruteforce">Detect ssh bruteforce</td>') !== false, 'descriptions sit in their own clipped column with a tooltip');
check(strpos($html, $t['rules_timer_ok']) !== false && strpos($html, 'title="' . date('Y-m-d H:i', strtotime('2026-12-04T23:02:03Z')) . '"') !== false, 'shows the hub update timer and its next run');
check(strpos($html, htmlspecialchars($t['rules_timer_hint'])) === false, 'no missing-timer hint when the timer exists');

// --- allowlist actions -----------------------------------------------------------
$GLOBALS['calls'] = array();
$html = render(array('action' => 'allow_add', 'token' => $token, 'target' => ' 203.0.113.9 ', 'hours' => '168', 'comment' => "--office\nnet", 'tab' => 'allowlist'));
$adds = calls_of('allow-add');
check($adds === array(array('allow-add', '203.0.113.9', '168', 'office net')), 'adds with trimmed target, hours and a cleaned comment');
check(strpos($html, 'cs-notice cs-good') !== false && strpos($html, $t['ok_added']) !== false, 'reports a successful add');
check(preg_match('#id="cs-tab-allowlist"[^>]*aria-selected="true"#', $html) === 1, 'stays on the allowlist tab after a change');
check(array_search(array('allow-add', '203.0.113.9', '168', 'office net'), $GLOBALS['calls'], true) < array_search(array('allowlists'), $GLOBALS['calls'], true), 'change runs before the list is loaded');

$GLOBALS['calls'] = array();
$html = render(array('action' => 'allow_add', 'token' => 'forged', 'target' => '203.0.113.9', 'hours' => '0'));
check(!calls_of('allow-add') && strpos($html, $t['err_token']) !== false, 'a wrong token is refused');

$GLOBALS['calls'] = array();
render(array('action' => 'allow_add', 'target' => '203.0.113.9', 'hours' => '0'));
check(!calls_of('allow-add'), 'a missing token is refused');

$GLOBALS['fake']['secret'] = array(1, '', 'sudo: a password is required');
$GLOBALS['calls'] = array();
render(array('action' => 'allow_add', 'token' => '', 'target' => '203.0.113.9', 'hours' => '0'));
check(!calls_of('allow-add'), 'no secret means no changes, even with an empty token');
$GLOBALS['fake'] = lapi_fake();

$GLOBALS['calls'] = array();
$html = render(array('action' => 'allow_add', 'token' => $token, 'target' => '1.2.3.4; reboot', 'hours' => '0'));
check(!calls_of('allow-add') && strpos($html, $t['err_target']) !== false, 'an invalid target is refused');

$GLOBALS['calls'] = array();
render(array('action' => 'allow_add', 'token' => $token, 'target' => '203.0.113.9', 'hours' => '5'));
check(!calls_of('allow-add'), 'an unlisted duration is refused');

$GLOBALS['calls'] = array();
render(array('action' => 'allow_add', 'token' => $token, 'target' => '203.0.113.9', 'hours' => '024'));
check(calls_of('allow-add') === array(array('allow-add', '203.0.113.9', '24', '')), 'hours are normalised before the helper sees them');

$GLOBALS['calls'] = array();
$html = render(array('action' => 'allow_remove', 'token' => $token, 'list' => 'directadmin', 'target' => '87.61.100.252'));
check(calls_of('allow-remove') === array(array('allow-remove', 'directadmin', '87.61.100.252')), 'removes from the named list');
check(strpos($html, $t['ok_removed']) !== false, 'reports a removal');

$GLOBALS['calls'] = array();
render(array('action' => 'allow_remove', 'token' => $token, 'list' => '--all', 'target' => '87.61.100.252'));
check(!calls_of('allow-remove'), 'a list name that looks like a flag is refused');

$GLOBALS['fake']['allow-add 203.0.113.9 0 '] = array(1, '', 'level=fatal msg="value already in allowlist"');
$html = render(array('action' => 'allow_add', 'token' => $token, 'target' => '203.0.113.9', 'hours' => '0'));
check(strpos($html, 'cs-notice cs-bad') !== false && strpos($html, 'value already in allowlist') !== false, 'shows a cscli error from an add');

// --- agent host --------------------------------------------------------------
$GLOBALS['fake'] = lapi_fake();
$GLOBALS['fake']['info'] = array(0, "mode=agent\nurl=http://10.0.0.3:8080\nversion=v1.6.8\n", '');
$GLOBALS['calls'] = array();
$html = render();
check(!calls_of('machines') && !calls_of('bouncers') && !calls_of('allowlists'), 'agent does not query machines, bouncers or allowlists');
check(!calls_of('secret') && strpos($html, 'name="token"') === false, 'agent shows no change forms');
check(strpos($html, $t['intro_agent']) !== false && strpos($html, $t['allow_agent']) !== false, 'agent points to the LAPI for allowlists');
check(strpos($html, '198.51.100.7') !== false && strpos($html, 'crowdsecurity/ssh-bf') !== false, 'agent still shows bans and its own rules');

$GLOBALS['fake']['hubtimer'] = array(0, "LoadState=not-found\n", '');
$html = render();
check(strpos($html, $t['rules_timer_missing']) !== false && strpos($html, htmlspecialchars($t['rules_timer_hint'])) !== false, 'a server without the timer gets a hint');

// --- empty lists and errors ----------------------------------------------------
$GLOBALS['fake'] = lapi_fake();
$GLOBALS['fake']['decisions'] = array(0, "null\n", '');
$GLOBALS['fake']['allowlists'] = array(0, "null\n", '');
$GLOBALS['fake']['alerts'] = array(1, '', 'level=fatal msg="incorrect Username or Password"');
$html = render();
check(strpos($html, $t['none_decisions']) !== false && strpos($html, $t['allow_none']) !== false, 'cscli "null" means an empty list');
check(strpos($html, 'incorrect Username or Password') !== false, 'shows a cscli error');

$GLOBALS['fake'] = array('services' => array(1, '', 'sudo: a password is required'));
$GLOBALS['calls'] = array();
$html = render();
check(strpos($html, $t['setup_title']) !== false && strpos($html, 'a password is required') !== false, 'missing sudo rule shows setup hint');
check($GLOBALS['calls'] === array(array('services')), 'stops after the setup error');

// --- strings ---------------------------------------------------------------------
$en = require __DIR__ . '/../lang/en.php';
foreach (glob(__DIR__ . '/../lang/*.php') as $file) {
    $code = basename($file, '.php');
    $strings = require $file;
    $bad = array_filter($strings, static function (string $s): bool {
        return preg_match('/[^\x{00}-\x{FF}]/u', $s) !== 0;
    });
    check(!$bad, "$code strings are Latin-1 only");
    check(array_keys($strings) === array_keys($en), "$code has the same keys as English");
}
$used = array();
preg_match_all("/\\\$t\\['([a-z0-9_]+)'\\]/", (string) file_get_contents(__DIR__ . '/../admin/index.html'), $m);
$missing = array_diff(array_unique($m[1]), array_keys($en));
check(!$missing, 'every string the page uses exists' . ($missing ? ': ' . implode(', ', $missing) : ''));

echo $failures === 0 ? "\nAll tests passed.\n" : "\n$failures test(s) failed.\n";
exit($failures === 0 ? 0 : 1);
