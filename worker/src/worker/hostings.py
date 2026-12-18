"""Registry of client hostings, kept only at home (never on Getspace).

The panel knows a site only by its alias; this file maps the alias to SSH details.
Format (TOML), path in WORKER_HOSTINGS:

    [sites.salon-anna]
    host = "s1.example-hosting.pl"
    port = 222
    username = "login"
    key = "/secrets/keys/salon-anna"          # private key, one per client
    host_key = "ssh-ed25519 AAAA..."          # recorded at onboarding
    domain = "salon-anna.pl"
"""

import tomllib
from dataclasses import dataclass
from pathlib import Path

from .ssh import Hosting, site_path


class UnknownSite(Exception):
    pass


@dataclass(frozen=True)
class Site:
    hosting: Hosting
    domain: str


class HostingRegistry:
    def __init__(self, sites: dict[str, Site]):
        self._sites = sites

    @classmethod
    def load(cls, path: Path) -> "HostingRegistry":
        raw = tomllib.loads(path.read_text(encoding="utf-8")).get("sites", {})
        sites = {}
        for alias, s in raw.items():
            site_path(s["domain"])  # validates the domain early
            hosting = Hosting(s["host"], int(s.get("port", 222)), s["username"], Path(s["key"]), s["host_key"])
            sites[alias] = Site(hosting, s["domain"])
        return cls(sites)

    def get(self, alias: str) -> Site:
        try:
            return self._sites[alias]
        except KeyError:
            raise UnknownSite(f"no hosting configured for site alias {alias!r}") from None
