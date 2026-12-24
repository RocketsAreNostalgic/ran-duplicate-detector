#!/usr/bin/env bash
#
# Install the release ZIP on a single site, then on a three-site network, and
# check that a similar title is found, that each site keeps its own settings and
# that deleting the plugin removes them all.
#
# Usage: bash scripts/check-multisite-install.sh <wordpress-path> <release-zip>
# The install must be a fresh single site. This turns it into a network
# permanently, so never point it at a site you want to keep.

set -euo pipefail

usage='Usage: check-multisite-install.sh <disposable-wordpress-path> <release-zip>'
wp_path="${1:?$usage}"
zip="${2:?$usage}"
plugin='ran-duplicate-detector'
option='ran_duplicate_detector_settings'
legacy_option='orionrush_duplicate_detector'

site() {
	local url="$1"
	shift
	wp "$@" --path="$wp_path" --url="$url"
}

fail() {
	echo "$1" >&2
	exit 1
}

save_post_types() {
	site "$1" option update "$option" "{\"post_types\":[\"$2\"]}" --format=json
}

# Confirm the post types that the running plugin uses on a site.
assert_post_types() {
	local actual
	actual="$(site "$1" eval 'echo implode( ",", ( new Ran\DuplicateDetector\Settings() )->get()["post_types"] );')"
	[ "$actual" = "$2" ] || fail "Expected $1 to check $2, but it checks ${actual}."
}

# Confirm that a title finds a similar one, on this version of WordPress and PHP.
assert_similar_title() {
	local found
	site "$1" post create --post_title='How to Grow Tomatoes' --post_status=publish
	found="$(site "$1" --user=1 eval 'echo ( new Ran\DuplicateDetector\DuplicateMatcher( new Ran\DuplicateDetector\Settings() ) )->find( "Growing Tomatoes", "post" )["matches"][0]["title"] ?? "nothing";')"
	[ "$found" = 'How to Grow Tomatoes' ] || fail "Expected a similar title, but found ${found}."
}

assert_clean() {
	local url remaining
	for url in "$@"; do
		remaining="$(site "$url" option list --search="*ran_duplicate_detector*" --format=count)"
		[ "$remaining" = '0' ] || fail "Deleting the plugin left its settings on $url."
	done
}

main_url="$(wp option get siteurl --path="$wp_path")"
second_url="${main_url%/}/second"
third_url="${main_url%/}/third"

# Single site.
site "$main_url" plugin install "$zip" --activate
assert_similar_title "$main_url"
save_post_types "$main_url" page
assert_post_types "$main_url" page
site "$main_url" plugin deactivate "$plugin"
site "$main_url" plugin uninstall "$plugin"
assert_clean "$main_url"

# Network, active on one site only.
wp core multisite-convert --path="$wp_path"
site "$main_url" site create --slug=second
site "$main_url" site create --slug=third
site "$main_url" core is-installed --network || fail 'WordPress is not running as a network.'
site_count="$(site "$main_url" site list --format=count)"
[ "$site_count" = '3' ] || fail "Expected three sites on the network, but found ${site_count}."

site "$main_url" plugin install "$zip"
site "$second_url" plugin activate "$plugin"
save_post_types "$second_url" page
assert_post_types "$second_url" page
main_status="$(site "$main_url" plugin get "$plugin" --field=status)"
[ "$main_status" = 'inactive' ] || fail "Expected the plugin to be inactive on the main site, but it is ${main_status}."
site "$second_url" plugin deactivate "$plugin"

# Network, active on every site. The third site has settings from the older
# plugin, which are imported on admin_init when its dashboard first loads.
site "$third_url" option update "$legacy_option" '{"post_types":["page"]}' --format=json
site "$main_url" plugin activate "$plugin" --network
save_post_types "$main_url" post
site "$third_url" eval 'require_once ABSPATH . "wp-admin/includes/admin.php"; do_action( "admin_init" );'
site "$third_url" option get "$option" --format=json || fail "The older settings were not imported on $third_url."
assert_post_types "$main_url" post
assert_post_types "$second_url" page
assert_post_types "$third_url" page

site "$main_url" plugin deactivate "$plugin" --network
site "$main_url" plugin uninstall "$plugin"
assert_clean "$main_url" "$second_url" "$third_url"
site "$third_url" option get "$legacy_option" --format=json || fail 'Deleting the plugin removed the older plugin settings.'

echo 'Single-site and multisite install checks passed.'
