"""Validation of jobs received from the panel against the shared JSON contract."""

import json
import os
from functools import cache
from pathlib import Path

from jsonschema import Draft202012Validator

_DEFAULT_DIR = Path(__file__).resolve().parents[3] / "contracts"


def contracts_dir() -> Path:
    return Path(os.environ.get("CONTRACTS_DIR", _DEFAULT_DIR))


@cache
def _job_validator() -> Draft202012Validator:
    schema = json.loads((contracts_dir() / "job.schema.json").read_text(encoding="utf-8"))
    Draft202012Validator.check_schema(schema)
    return Draft202012Validator(schema)


def job_errors(job: object) -> list[str]:
    """Return human-readable contract violations; an empty list means the job is valid."""
    return [f"{'/'.join(map(str, e.path)) or '(root)'}: {e.message}" for e in _job_validator().iter_errors(job)]
