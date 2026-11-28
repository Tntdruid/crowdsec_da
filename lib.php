<?php
// Data access and formatting for the admin status page. Everything that
// needs root goes through /usr/local/sbin/crowdsec-da-helper via sudo.

const CROWDSEC_DA_HELPER = '/usr/local/sbin/crowdsec-da-helper';

// Tests define their own crowdsec_run() before including this file.
if (!function_exists('crowdsec_run')) {
    /**
     * Runs one helper subcommand as root.
     * Returns array(exit code, stdout, stderr).
     */
    function crowdsec_run(string $command): array
    {
        $argv = array('sudo', '-n', CROWDSEC_DA_HELPER, $command);
        if (function_exists('proc_open')) {
            $proc = @proc_open($argv, array(1 => array('pipe', 'w'), 2 => array('pipe', 'w')), $pipes);
            if (is_resource($proc)) {
                $out = (string) stream_get_contents($pipes[1]);
                $err = (string) stream_get_contents($pipes[2]);
                fclose($pipes[1]);
                fclose($pipes[2]);
                return array(proc_close($proc), $out, $err);
            }
        }
        if (function_exists('exec')) {
            $lines = array();
            $rc = 1;
            @exec(implode(' ', array_map('escapeshellarg', $argv)) . ' 2>/dev/null', $lines, $rc);
            return array($rc, implode("\n", $lines), '');
        }
        return array(127, '', 'proc_open and exec are disabled in PHP');
    }
}

function crowdsec_init_timezone(): void
{
    $zone = '';
    $link = @readlink('/etc/localtime');
    if (is_string($link) && preg_match('#zoneinfo/(.+)$#', $link, $m)) {
        $zone = $m[1];
    }
    if ($zone === '' || !@date_default_timezone_set($zone)) {
        date_default_timezone_set(@date_default_timezone_get());
    }
}

/** Returns array('ok' => bool, 'data' => array, 'error' => string). */
function crowdsec_json(string $command): array
{
    list($rc, $out, $err) = crowdsec_run($command);
    if ($rc !== 0) {
        return array('ok' => false, 'data' => array(), 'error' => trim($err !== '' ? $err : $out));
    }
    $out = trim($out);
    // cscli prints "null" when a list is empty.
    if ($out === '' || $out === 'null') {
        return array('ok' => true, 'data' => array(), 'error' => '');
    }
    $data = json_decode($out, true);
    if (!is_array($data)) {
        return array('ok' => false, 'data' => array(), 'error' => 'Unexpected output from cscli: ' . substr($out, 0, 300));
    }
    return array('ok' => true, 'data' => $data, 'error' => '');
}

/** Parses "key=value" or "key value" lines into an array. */
function crowdsec_lines(string $out, string $separator): array
{
    $result = array();
    foreach (preg_split('/\r?\n/', trim($out)) as $line) {
        $parts = explode($separator, $line, 2);
        if (count($parts) === 2 && $parts[0] !== '') {
            $result[trim($parts[0])] = trim($parts[1]);
        }
    }
    return $result;
}

/** First non-empty value among $keys (cscli's JSON naming differs by version). */
function crowdsec_pick(array $row, array $keys, $default = '')
{
    foreach ($keys as $key) {
        if (isset($row[$key]) && $row[$key] !== '' && $row[$key] !== null) {
            return $row[$key];
        }
    }
    return $default;
}

/** RFC 3339 timestamp (with optional nanoseconds) to Unix time, or null. */
function crowdsec_time($value): ?int
{
    if (!is_string($value) || $value === '') {
        return null;
    }
    $ts = strtotime(preg_replace('/\.\d+/', '', $value));
    // Go's zero time (0001-01-01) means "never".
    return ($ts === false || $ts < 315532800) ? null : $ts;
}

/** Go duration ("3h59m12.5s", "-2s") to seconds, or null. */
function crowdsec_duration_seconds($value): ?int
{
    if (!is_string($value) || !preg_match('/^(-)?(?:(\d+)h)?(?:(\d+)m(?!s))?(?:([\d.]+)s)?/', $value, $m) || $m[0] === '' || $m[0] === '-') {
        return null;
    }
    $seconds = (int) ($m[2] ?? 0) * 3600 + (int) ($m[3] ?? 0) * 60 + (int) floor((float) ($m[4] ?? 0));
    return ($m[1] ?? '') === '-' ? -$seconds : $seconds;
}

function crowdsec_format_seconds(int $seconds, array $t): string
{
    if ($seconds <= 0) {
        return $t['expired'];
    }
    $d = intdiv($seconds, 86400);
    $h = intdiv($seconds % 86400, 3600);
    $m = intdiv($seconds % 3600, 60);
    if ($d > 0) {
        return $d . $t['unit_d'] . ($h > 0 ? ' ' . $h . $t['unit_h'] : '');
    }
    if ($h > 0) {
        return $h . $t['unit_h'] . ($m > 0 ? ' ' . $m . $t['unit_m'] : '');
    }
    return $m > 0 ? $m . $t['unit_m'] : $seconds . $t['unit_s'];
}

function crowdsec_ago(?int $ts, array $t, ?int $now = null): string
{
    if ($ts === null) {
        return $t['never'];
    }
    $diff = max(0, ($now ?? time()) - $ts);
    return sprintf($t['ago'], crowdsec_format_seconds(max(1, $diff), $t));
}

/** 'up' within 5 minutes, 'warn' within an hour, otherwise 'down'. */
function crowdsec_freshness(?int $ts, ?int $now = null): string
{
    if ($ts === null) {
        return 'down';
    }
    $age = ($now ?? time()) - $ts;
    return $age <= 300 ? 'up' : ($age <= 3600 ? 'warn' : 'down');
}

function crowdsec_machine_rows(array $machines): array
{
    $rows = array();
    foreach ($machines as $m) {
        if (!is_array($m)) {
            continue;
        }
        $rows[] = array(
            'name' => (string) crowdsec_pick($m, array('machineId', 'machine_id', 'name')),
            'ip' => (string) crowdsec_pick($m, array('ipAddress', 'ip_address')),
            'validated' => (bool) crowdsec_pick($m, array('isValidated', 'is_validated'), false),
            'seen' => crowdsec_time(crowdsec_pick($m, array('last_heartbeat', 'lastHeartbeat', 'last_push'))),
            'version' => (string) crowdsec_pick($m, array('version')),
        );
    }
    return $rows;
}

function crowdsec_bouncer_rows(array $bouncers): array
{
    $rows = array();
    foreach ($bouncers as $b) {
        if (!is_array($b)) {
            continue;
        }
        $rows[] = array(
            'name' => (string) crowdsec_pick($b, array('name')),
            'ip' => (string) crowdsec_pick($b, array('ip_address', 'ipAddress')),
            'revoked' => (bool) crowdsec_pick($b, array('revoked'), false),
            'seen' => crowdsec_time(crowdsec_pick($b, array('last_pull', 'lastPull'))),
            'type' => (string) crowdsec_pick($b, array('type')),
            'version' => (string) crowdsec_pick($b, array('version')),
        );
    }
    return $rows;
}

/** Flattens `cscli decisions list -o json` (alerts with decisions) into rows. */
function crowdsec_decision_rows(array $alerts): array
{
    $rows = array();
    foreach ($alerts as $alert) {
        if (!is_array($alert) || !is_array($alert['decisions'] ?? null)) {
            continue;
        }
        $source = is_array($alert['source'] ?? null) ? $alert['source'] : array();
        foreach ($alert['decisions'] as $d) {
            if (!is_array($d)) {
                continue;
            }
            $rows[] = array(
                'value' => (string) crowdsec_pick($d, array('value'), crowdsec_pick($source, array('value', 'ip'))),
                'type' => (string) crowdsec_pick($d, array('type'), 'ban'),
                'scenario' => (string) crowdsec_pick($d, array('scenario'), crowdsec_pick($alert, array('scenario'))),
                'origin' => (string) crowdsec_pick($d, array('origin')),
                'remaining' => crowdsec_duration_seconds(crowdsec_pick($d, array('duration'))),
                'simulated' => (bool) crowdsec_pick($d, array('simulated'), false),
                'country' => (string) crowdsec_pick($source, array('cn')),
                'as' => (string) crowdsec_pick($source, array('as_name')),
                'machine' => (string) crowdsec_pick($alert, array('machine_id')),
                'created' => crowdsec_time(crowdsec_pick($alert, array('created_at'))),
            );
        }
    }
    usort($rows, static function (array $a, array $b): int {
        return ($b['created'] ?? 0) <=> ($a['created'] ?? 0);
    });
    return $rows;
}

function crowdsec_alert_rows(array $alerts): array
{
    $rows = array();
    foreach ($alerts as $alert) {
        if (!is_array($alert)) {
            continue;
        }
        $source = is_array($alert['source'] ?? null) ? $alert['source'] : array();
        $rows[] = array(
            'created' => crowdsec_time(crowdsec_pick($alert, array('created_at', 'start_at'))),
            'scenario' => (string) crowdsec_pick($alert, array('scenario')),
            'value' => (string) crowdsec_pick($source, array('value', 'ip', 'range')),
            'country' => (string) crowdsec_pick($source, array('cn')),
            'events' => (int) crowdsec_pick($alert, array('events_count'), 0),
            'machine' => (string) crowdsec_pick($alert, array('machine_id')),
            'decisions' => is_array($alert['decisions'] ?? null) ? count($alert['decisions']) : 0,
            'simulated' => (bool) crowdsec_pick($alert, array('simulated'), false),
        );
    }
    usort($rows, static function (array $a, array $b): int {
        return ($b['created'] ?? 0) <=> ($a['created'] ?? 0);
    });
    return $rows;
}

/** Collects everything the page shows. */
function crowdsec_status(): array
{
    list($rc, $out, $err) = crowdsec_run('services');
    if ($rc !== 0) {
        return array('setup_error' => trim($err !== '' ? $err : $out));
    }
    $status = array('setup_error' => null, 'services' => crowdsec_lines($out, ' '));

    list($rc, $out, $err) = crowdsec_run('info');
    $status['info'] = $rc === 0 ? crowdsec_lines($out, '=') : array();
    $status['info_error'] = $rc === 0 ? '' : trim($err !== '' ? $err : $out);
    $status['is_lapi'] = ($status['info']['mode'] ?? 'lapi') !== 'agent';

    // An agent's own database is stale once it reports to a remote LAPI,
    // so machines/bouncers are only meaningful where the LAPI runs.
    if ($status['is_lapi']) {
        $status['machines'] = crowdsec_json('machines');
        $status['bouncers'] = crowdsec_json('bouncers');
    }
    $status['decisions'] = crowdsec_json('decisions');
    $status['alerts'] = crowdsec_json('alerts');
    return $status;
}
