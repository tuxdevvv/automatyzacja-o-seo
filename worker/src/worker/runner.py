"""One iteration of the worker: lease a job, run it, report the result.

Only job types listed in HANDLERS can run; everything else is refused. Failures are
reported to the panel as 'failed' with a short message, never raised out of here.
"""

import logging
import re
from collections.abc import Awaitable, Callable

from . import ssh
from .contracts import job_errors, result_errors
from .hostings import HostingRegistry, UnknownSite

log = logging.getLogger(__name__)
_UUID = re.compile(r"^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$")

Handler = Callable[[dict, HostingRegistry], Awaitable[dict]]


async def site_check(job: dict, registry: HostingRegistry) -> dict:
    site = registry.get(job["site_alias"])
    return {"wp_version": await ssh.wp_core_version(site.hosting, site.domain)}


HANDLERS: dict[str, Handler] = {"site.check": site_check}


def _failed(attempt: int, message: str) -> dict:
    return {"attempt": attempt, "status": "failed", "data": {}, "error": message[:500]}


async def run_once(client, registry: HostingRegistry) -> bool:
    """Returns True when a job was handled, False when the queue was empty."""
    job = client.lease()
    if job is None:
        return False

    errors = job_errors(job)
    if errors:
        log.warning("job outside the contract: %s", errors[0])
        if isinstance(job, dict) and _UUID.match(str(job.get("id", ""))) and isinstance(job.get("attempt"), int):
            client.report(job["id"], _failed(job["attempt"], "job violates contract"))
        return True

    handler = HANDLERS.get(job["type"])
    try:
        if handler is None:
            raise UnknownSite(f"no handler for job type {job['type']!r}")
        result = {"attempt": job["attempt"], "status": "done", "data": await handler(job, registry), "error": None}
    except (ssh.HostingError, UnknownSite) as e:
        result = _failed(job["attempt"], f"{type(e).__name__}: {e}")
    except Exception as e:  # noqa: BLE001 - report, keep the worker alive
        log.exception("job %s crashed", job["id"])
        result = _failed(job["attempt"], f"internal error: {type(e).__name__}")

    if result_errors(job["type"], result):
        result = _failed(job["attempt"], "result violates contract")
    client.report(job["id"], result)
    log.info("job %s (%s) -> %s", job["id"], job["type"], result["status"])
    return True
