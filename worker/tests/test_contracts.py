import json

import pytest

from worker.contracts import contracts_dir, job_errors, result_errors

EXAMPLES = contracts_dir() / "examples"


def load(path):
    return json.loads(path.read_text(encoding="utf-8"))


def files(kind, validity):
    found = sorted((EXAMPLES / kind / validity).glob("*.json"))
    assert found, f"no examples in {kind}/{validity}"
    return found


@pytest.mark.parametrize("path", files("job", "valid"), ids=lambda p: p.name)
def test_valid_jobs_pass(path):
    assert job_errors(load(path)) == []


@pytest.mark.parametrize("path", files("job", "invalid"), ids=lambda p: p.name)
def test_invalid_jobs_are_rejected(path):
    assert job_errors(load(path)) != []


@pytest.mark.parametrize("path", files("result", "valid"), ids=lambda p: p.name)
def test_valid_results_pass(path):
    assert result_errors("site.check", load(path)) == []


@pytest.mark.parametrize("path", files("result", "invalid"), ids=lambda p: p.name)
def test_invalid_results_are_rejected(path):
    assert result_errors("site.check", load(path)) != []


def test_done_result_data_is_checked_per_type():
    result = {"attempt": 1, "status": "done", "data": {"wp_version": "7.2; rm -rf"}, "error": None}
    assert result_errors("site.check", result) != []
    assert result_errors("unknown.type", {**result, "data": {}}) != []
