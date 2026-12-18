import json

import pytest

from worker.contracts import contracts_dir
from worker.signing import sign, signed_headers

VECTORS = json.loads((contracts_dir() / "signing-vectors.json").read_text(encoding="utf-8"))["vectors"]


@pytest.mark.parametrize("v", VECTORS, ids=lambda v: v["name"])
def test_shared_vectors(v):
    got = sign(v["secret"], v["timestamp"], v["nonce"], v["method"], v["path"], v["body"].encode())
    assert got == v["signature"]


def test_headers_use_fresh_nonce_each_time():
    a = signed_headers("s" * 32, "POST", "/api/worker/lease", b"")
    b = signed_headers("s" * 32, "POST", "/api/worker/lease", b"")
    assert a["X-Worker-Nonce"] != b["X-Worker-Nonce"]
