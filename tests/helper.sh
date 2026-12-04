#!/bin/sh
# Checks crowdsec-da-helper's argument handling and its LAPI/agent detection.
#   sh tests/helper.sh
set -u
HERE=$(cd "$(dirname "$0")" && pwd)
HELPER="$HERE/../scripts/crowdsec-da-helper"
failures=0
check() { # check <description> <expected> <actual>
    if [ "$2" = "$3" ]; then echo "ok   $1"; else echo "FAIL $1 (expected '$2', got '$3')"; failures=$((failures + 1)); fi
}

sh "$HELPER" >/dev/null 2>&1; check "no arguments is a usage error" 2 $?
sh "$HELPER" machines extra >/dev/null 2>&1; check "extra arguments are rejected" 2 $?
sh "$HELPER" "decisions delete --all" >/dev/null 2>&1; check "unknown subcommand is rejected" 2 $?
sh "$HELPER" ban 1.2.3.4 4h >/dev/null 2>&1; check "write commands do not exist" 2 $?

# allow-add / allow-remove: bad input stops with 2 before cscli is looked up;
# good input gets as far as cscli, which is missing here (127).
nl='
'
run() { sh "$HELPER" "$@" >/dev/null 2>&1; echo $?; }
check "allow-add rejects a non-IP" 2 "$(run allow-add "1.2.3.4;id" 0 x)"
check "allow-add rejects a flag as target" 2 "$(run allow-add --all 0 x)"
check "allow-add rejects odd hours" 2 "$(run allow-add 1.2.3.4 024 x)"
check "allow-add rejects 10000 hours" 2 "$(run allow-add 1.2.3.4 10000 x)"
check "allow-add rejects a comment that looks like a flag" 2 "$(run allow-add 1.2.3.4 0 --force)"
check "allow-add rejects control characters" 2 "$(run allow-add 1.2.3.4 0 "a${nl}b")"
check "allow-add rejects missing arguments" 2 "$(run allow-add 1.2.3.4 0)"
check "allow-add accepts good input" 127 "$(run allow-add 192.0.2.0/24 168 "office net")"
check "allow-add accepts an empty comment" 127 "$(run allow-add 2001:db8::1 0 "")"
check "allow-remove rejects a flag as list" 2 "$(run allow-remove --all 1.2.3.4)"
check "allow-remove rejects a bad target" 2 "$(run allow-remove directadmin "x y")"
check "allow-remove accepts good input" 127 "$(run allow-remove directadmin 1.2.3.4)"
check "allowlist rejects a bad name" 2 "$(run allowlist "a b")"
check "read commands take no arguments" 2 "$(run hub extra)"
check "hubtimer takes no arguments" 2 "$(run hubtimer x)"

# Pull lapi_mode() out of the helper and run it against sample configs.
eval "$(sed -n '/^lapi_mode()/,/^}/p' "$HELPER")"
CONF_DIR=$(mktemp -d)
trap 'rm -rf "$CONF_DIR"' EXIT

cat > "$CONF_DIR/config.yaml" <<'YAML'
api:
  client:
    credentials_path: /etc/crowdsec/local_api_credentials.yaml
  server:
    log_level: info
    listen_uri: 10.0.0.3:8080
    online_client:
      credentials_path: /etc/crowdsec/online_api_credentials.yaml
prometheus:
  enabled: false
YAML
check "no enable key means LAPI" lapi "$(lapi_mode)"

cat > "$CONF_DIR/config.yaml" <<'YAML'
common:
  daemonize: true
api:
  client:
    insecure_skip_verify: false
  server:
    enable: false # agent only
    log_level: info
    listen_uri: 127.0.0.1:8080
prometheus:
  enabled: true
YAML
check "api.server.enable: false means agent" agent "$(lapi_mode)"

sed 's/enable: false # agent only/enable: "false"/' "$CONF_DIR/config.yaml" > "$CONF_DIR/c" && mv "$CONF_DIR/c" "$CONF_DIR/config.yaml"
check "quoted false is an agent too" agent "$(lapi_mode)"

printf 'api:\n    server:\n        enable: true\n' > "$CONF_DIR/config.yaml.local"
check "config.yaml.local overrides config.yaml" lapi "$(lapi_mode)"
rm "$CONF_DIR/config.yaml.local"

printf 'api:\n  client:\n    enable: false\n  server:\n    listen_uri: 1.2.3.4:8080\n' > "$CONF_DIR/config.yaml"
check "enable under api.client is ignored" lapi "$(lapi_mode)"

echo
[ "$failures" -eq 0 ] && echo "All helper tests passed." || echo "$failures helper test(s) failed."
[ "$failures" -eq 0 ]
