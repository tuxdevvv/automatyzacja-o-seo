import asyncio
from pathlib import Path

import pytest

from worker import runner, ssh
from worker.hostings import HostingRegistry, Site, UnknownSite

JOB = {
    "id": "3f1c2a9e-8b4d-4c6e-9f10-2a7b5c8d9e01",
    "type": "site.check",
    "site_alias": "test-wordpress",
    "attempt": 2,
    "created_at": "2026-12-18T20:00:00Z",
    "payload": {},
}


class FakePanel:
    def __init__(self, job):
        self.job, self.reports = job, []

    def lease(self):
        job, self.job = self.job, None
        return job

    def report(self, task_id, result):
        self.reports.append((task_id, result))


REGISTRY = HostingRegistry({
    "test-wordpress": Site(ssh.Hosting("h", 222, "u", Path("k"), "ssh-ed25519 AAAA"), "wordpress.test"),
})


def run(panel):
    return asyncio.run(runner.run_once(panel, REGISTRY))


def test_empty_queue():
    assert run(FakePanel(None)) is False


def test_success_is_reported_with_the_same_attempt(monkeypatch):
    async def version(hosting, domain):
        assert domain == "wordpress.test"
        return "7.2"

    monkeypatch.setattr(ssh, "wp_core_version", version)
    panel = FakePanel(dict(JOB))
    assert run(panel) is True
    assert panel.reports == [(JOB["id"], {"attempt": 2, "status": "done", "data": {"wp_version": "7.2"}, "error": None})]


def test_hosting_error_is_reported_not_raised(monkeypatch):
    async def version(hosting, domain):
        raise ssh.HostKeyMismatch("host key changed")

    monkeypatch.setattr(ssh, "wp_core_version", version)
    panel = FakePanel(dict(JOB))
    run(panel)
    _, result = panel.reports[0]
    assert result["status"] == "failed" and result["error"].startswith("HostKeyMismatch")


def test_unexpected_crash_does_not_leak_details(monkeypatch):
    async def version(hosting, domain):
        raise RuntimeError("secret path /secrets/keys/x")

    monkeypatch.setattr(ssh, "wp_core_version", version)
    panel = FakePanel(dict(JOB))
    run(panel)
    assert panel.reports[0][1]["error"] == "internal error: RuntimeError"


def test_unknown_alias_is_reported():
    panel = FakePanel({**JOB, "site_alias": "nieznany"})
    run(panel)
    assert panel.reports[0][1]["error"].startswith("UnknownSite")


@pytest.mark.parametrize("bad", [
    {**JOB, "type": "shell.exec"},
    {**JOB, "payload": {"command": "rm -rf ~"}},
    {**JOB, "site_alias": "../../etc"},
])
def test_job_outside_contract_is_refused_without_running(monkeypatch, bad):
    async def never(*args):
        raise AssertionError("handler must not run")

    monkeypatch.setattr(ssh, "wp_core_version", never)
    panel = FakePanel(bad)
    run(panel)
    assert panel.reports == [(JOB["id"], {"attempt": 2, "status": "failed", "data": {}, "error": "job violates contract"})]


def test_garbage_from_panel_is_ignored():
    panel = FakePanel({"hello": "world"})
    assert run(panel) is True
    assert panel.reports == []


def test_result_outside_contract_becomes_failure(monkeypatch):
    async def version(hosting, domain):
        return "<script>"

    monkeypatch.setattr(ssh, "wp_core_version", version)
    panel = FakePanel(dict(JOB))
    run(panel)
    assert panel.reports[0][1]["error"] == "result violates contract"


def test_registry_loads_toml(tmp_path):
    f = tmp_path / "hostings.toml"
    f.write_text('[sites.a]\nhost = "h"\nport = 222\nusername = "u"\nkey = "/k"\nhost_key = "ssh-ed25519 AAAA"\ndomain = "a.pl"\n')
    assert HostingRegistry.load(f).get("a").domain == "a.pl"
    with pytest.raises(UnknownSite):
        HostingRegistry.load(f).get("b")


def test_registry_rejects_unsafe_domain(tmp_path):
    f = tmp_path / "hostings.toml"
    f.write_text('[sites.a]\nhost = "h"\nusername = "u"\nkey = "/k"\nhost_key = "x"\ndomain = "../etc"\n')
    with pytest.raises(ValueError):
        HostingRegistry.load(f)
