from pathlib import Path

import pytest

from worker.ssh import Hosting, site_path, wp_core_version_command


def test_site_path_follows_cyberfolks_layout():
    assert site_path("salon-anna.pl") == "domains/salon-anna.pl/public_html"


@pytest.mark.parametrize("domain", ["../etc", "a.pl; rm -rf ~", "a.pl/../../x", "$(id).pl", "", "localhost", "A.PL"])
def test_site_path_rejects_unsafe_domains(domain):
    with pytest.raises(ValueError):
        site_path(domain)


def test_command_is_fixed_template():
    assert wp_core_version_command("wordpress.test") == (
        "wp core version --path=domains/wordpress.test/public_html --skip-plugins --skip-themes"
    )


@pytest.mark.parametrize("username", ["root;id", "-oProxyCommand=x", "", "a b"])
def test_hosting_rejects_unsafe_username(username):
    with pytest.raises(ValueError):
        Hosting("h", 222, username, Path("k"), "ssh-ed25519 AAAA")
