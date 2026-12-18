"""Read-only SSH access to a client's hosting.

Rules enforced here, not left to callers:
- key-only login; password, keyboard-interactive and the SSH agent are never used,
- the server's host key must match the one recorded at onboarding (no trust-on-first-use),
- one session per task, a fixed timeout, and commands built only from fixed templates.
"""

import posixpath
import re
import shlex
from dataclasses import dataclass
from pathlib import Path

import asyncssh

CONNECT_TIMEOUT_S = 20
COMMAND_TIMEOUT_S = 60
_USERNAME = re.compile(r"^[a-z0-9][a-z0-9._@-]{0,63}$")
_VERSION = re.compile(r"^\d+\.\d+(\.\d+)?$")


class HostingError(Exception):
    """Base class for hosting access failures that a job should report, not crash on."""


class HostKeyMismatch(HostingError):
    """The server presented a different host key than the one recorded at onboarding."""


class AccessDenied(HostingError):
    """The server refused our key."""


@dataclass(frozen=True)
class Hosting:
    host: str
    port: int
    username: str
    client_key: Path   # private key file, readable only by the worker
    host_key: str      # recorded public host key line, e.g. "ssh-ed25519 AAAA..."

    def __post_init__(self):
        if not _USERNAME.match(self.username):
            raise ValueError(f"invalid SSH username: {self.username!r}")
        if not 1 <= self.port <= 65535:
            raise ValueError(f"invalid port: {self.port}")


def site_path(domain: str) -> str:
    """Path of a site's document root, cyber_Folks layout: ~/domains/<domain>/public_html."""
    if not re.fullmatch(r"[a-z0-9]([a-z0-9-]*[a-z0-9])?(\.[a-z0-9]([a-z0-9-]*[a-z0-9])?)+", domain):
        raise ValueError(f"invalid domain: {domain!r}")
    return posixpath.join("domains", domain, "public_html")


def wp_core_version_command(domain: str) -> str:
    return shlex.join(["wp", "core", "version", f"--path={site_path(domain)}", "--skip-plugins", "--skip-themes"])


def _known_hosts(hosting: Hosting) -> asyncssh.SSHKnownHosts:
    target = hosting.host if hosting.port == 22 else f"[{hosting.host}]:{hosting.port}"
    return asyncssh.import_known_hosts(f"{target} {hosting.host_key.strip()}\n")


async def _run(hosting: Hosting, command: str) -> str:
    try:
        async with asyncssh.connect(
            hosting.host,
            port=hosting.port,
            username=hosting.username,
            known_hosts=_known_hosts(hosting),
            client_keys=[str(hosting.client_key)],
            agent_path=None,
            password=None,
            preferred_auth="publickey",
            connect_timeout=CONNECT_TIMEOUT_S,
            config=None,
        ) as conn:
            result = await conn.run(command, check=True, timeout=COMMAND_TIMEOUT_S)
            return str(result.stdout)
    except asyncssh.HostKeyNotVerifiable as e:
        raise HostKeyMismatch(str(e)) from e
    except asyncssh.PermissionDenied as e:
        raise AccessDenied(str(e)) from e
    except (asyncssh.Error, OSError, TimeoutError) as e:
        raise HostingError(f"{type(e).__name__}: {e}") from e


async def wp_core_version(hosting: Hosting, domain: str) -> str:
    out = (await _run(hosting, wp_core_version_command(domain))).strip()
    if not _VERSION.match(out):
        raise HostingError(f"unexpected WP-CLI output: {out[:80]!r}")
    return out
