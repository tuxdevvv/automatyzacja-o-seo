"""Runs against the fake hosting from infra/ (make test-integration), never a real server."""

import asyncio
import os
from pathlib import Path

import asyncssh
import pytest

from worker.ssh import AccessDenied, Hosting, HostingError, HostKeyMismatch, wp_core_version

pytestmark = pytest.mark.integration

RUNTIME = Path(os.environ.get("FAKE_HOSTING_RUNTIME", "/runtime"))
EXPECTED_WP = os.environ.get("FAKE_HOSTING_WP_VERSION", "7.2")


def hosting(**overrides) -> Hosting:
    params = dict(
        host=os.environ.get("FAKE_HOSTING_HOST", "hosting"),
        port=222,
        username="testklient",
        client_key=RUNTIME / "client_key",
        host_key=" ".join((RUNTIME / "host_key.pub").read_text().split()[:2]),  # drop the comment
    )
    params.update(overrides)
    return Hosting(**params)


def test_reads_wordpress_version_with_key():
    assert asyncio.run(wp_core_version(hosting(), "wordpress.test")) == EXPECTED_WP


def test_rejects_server_with_different_host_key():
    other = asyncssh.generate_private_key("ssh-ed25519").export_public_key().decode()
    with pytest.raises(HostKeyMismatch):
        asyncio.run(wp_core_version(hosting(host_key=other), "wordpress.test"))


def test_unknown_client_key_is_refused(tmp_path):
    stranger = tmp_path / "stranger"
    asyncssh.generate_private_key("ssh-ed25519").write_private_key(str(stranger))
    with pytest.raises(AccessDenied):
        asyncio.run(wp_core_version(hosting(client_key=stranger), "wordpress.test"))


def test_missing_site_is_reported_not_crashed():
    with pytest.raises(HostingError):
        asyncio.run(wp_core_version(hosting(), "nie-ma-takiej.test"))
