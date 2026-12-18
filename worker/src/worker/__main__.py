"""Worker entry point: python -m worker. Polls the panel; the panel never connects here."""

import asyncio
import logging
import os
import random
import signal
import sys
from pathlib import Path

from .hostings import HostingRegistry
from .panel import PanelClient, PanelError
from .runner import run_once

VERSION = "0.1.0"
IDLE_SECONDS = (30, 60)
HEARTBEAT_EVERY = 300


async def main() -> None:
    logging.basicConfig(level=logging.INFO, format="%(asctime)s %(levelname)s %(name)s: %(message)s")
    logging.getLogger("asyncssh").setLevel(logging.WARNING)
    client = PanelClient(os.environ["PANEL_URL"], os.environ["WORKER_SECRET"])
    registry = HostingRegistry.load(Path(os.environ["WORKER_HOSTINGS"]))
    stop = asyncio.Event()
    for sig in (signal.SIGINT, signal.SIGTERM):
        asyncio.get_running_loop().add_signal_handler(sig, stop.set)

    if "--once" in sys.argv:  # used by the end-to-end test
        client.heartbeat(VERSION)
        await run_once(client, registry)
        return

    last_heartbeat, backoff = 0.0, 0
    while not stop.is_set():
        delay = random.uniform(*IDLE_SECONDS)
        try:
            now = asyncio.get_running_loop().time()
            if now - last_heartbeat >= HEARTBEAT_EVERY:
                client.heartbeat(VERSION)
                last_heartbeat = now
            if await run_once(client, registry):
                delay = 1
            backoff = 0
        except PanelError as e:
            backoff = min(backoff + 1, 6)
            delay = min(60 * 2**backoff, 1800)
            logging.warning("panel unreachable (%s), retry in %ds", e, delay)
        try:
            await asyncio.wait_for(stop.wait(), timeout=delay)
        except TimeoutError:
            pass


if __name__ == "__main__":
    asyncio.run(main())
