"""Validation against the JSON contracts shared with the panel (contracts/)."""

import json
import os
from functools import cache
from pathlib import Path

from jsonschema import Draft202012Validator

_DEFAULT_DIR = Path(__file__).resolve().parents[3] / "contracts"


def contracts_dir() -> Path:
    return Path(os.environ.get("CONTRACTS_DIR", _DEFAULT_DIR))


@cache
def _schema(name: str) -> dict:
    schema = json.loads((contracts_dir() / f"{name}.schema.json").read_text(encoding="utf-8"))
    Draft202012Validator.check_schema(schema)
    return schema


def _errors(schema: dict, instance: object) -> list[str]:
    return [
        f"{'/'.join(map(str, e.path)) or '(root)'}: {e.message}"
        for e in Draft202012Validator(schema).iter_errors(instance)
    ]


def job_errors(job: object) -> list[str]:
    """Contract violations of a job received from the panel; empty list = valid."""
    return _errors(_schema("job"), job)


def result_errors(job_type: str, result: object) -> list[str]:
    """Contract violations of a result we are about to send; 'done' data is checked per job type."""
    schema = _schema("result")
    errors = _errors(schema, result)
    if not errors and isinstance(result, dict) and result.get("status") == "done":
        data_schema = schema["$defs"].get(job_type)
        if data_schema is None:
            return [f"(root): no result data contract for job type {job_type!r}"]
        errors = _errors(data_schema, result["data"])
    return errors
