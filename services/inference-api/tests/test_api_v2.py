"""V2 contract tests against the trusted transferred artifact."""
import os
from pathlib import Path
import secrets
import sys

import numpy as np
import pytest
from fastapi.testclient import TestClient

sys.path.insert(0, str(Path(__file__).resolve().parents[1]))
from app import main_v2

SAMPLE = {
    "u235_enrichment_wt_percent": 1.6,
    "fuel_temperature_K": 566.483,
    "moderator_temperature_K": 566.483,
    "coolant_pressure_MPa": 15.51320325,
    "elemental_boron_ppm": 975.0,
    "pin_pitch_cm": 1.25984,
    "pellet_radius_cm": 0.39218,
    "insertion_percent": 50.0,
}


@pytest.fixture
def headers(monkeypatch):
    key = secrets.token_hex(32)
    monkeypatch.setenv("MCAI_INFERENCE_API_KEY", key)
    return {"Authorization": f"Bearer {key}"}


@pytest.fixture
def client(headers):
    root = Path(os.environ.get("MCAI_INFERENCE_V2_PACKAGE_DIR", main_v2.DEFAULT_PACKAGE))
    if not (root / "model_manifest.json").is_file():
        pytest.skip("Explicit v2 model package not available")
    with TestClient(main_v2.app, headers=headers) as c:
        assert c.get("/health").status_code == 200
        yield c


def test_model_info(client):
    info = client.get("/api/v2/model-info").json()
    assert info["package_version"] == "0.2.0"
    assert info["validated_input_ranges"] is None
    assert info["physical_acceptance"] == "NOT_ASSESSED"
    assert info["feature_order"] == list(SAMPLE)
    assert info["field_shape_zyx"] == [20, 17, 17]


def test_prediction_matches_direct(client):
    direct = main_v2.app.state.predictor.predict(SAMPLE, include_processed=True)
    r = client.post("/api/v2/predict", json={"scenario": SAMPLE, "include_processed": True})
    assert r.status_code == 200, r.text
    b = r.json()
    assert b["keff"] == float(direct["keff"][0])
    np.testing.assert_array_equal(b["raw_normalized_kappa_fission_zyx"],
                                  direct["raw_normalized_kappa_fission_zyx"][0])
    np.testing.assert_array_equal(b["postprocessed_nonnegative_normalized_kappa_fission_zyx"],
                                  direct["postprocessed_nonnegative_normalized_kappa_fission_zyx"][0])
    assert b["negative_voxel_count"] == int(direct["negative_voxel_count"][0])
    assert b["risk_indicators"] == direct["risk_indicators"][0]
    assert b["feature_domain_information"] == direct["feature_domain_information"][0]
    assert b["uncertainty"] is None
    assert client.post("/api/v2/predict", json={"scenario": SAMPLE}).json()[
        "postprocessed_nonnegative_normalized_kappa_fission_zyx"
    ] is None


@pytest.mark.parametrize("payload", [
    {"scenario": {**SAMPLE, "unexpected": 1}},
    {"scenario": {**SAMPLE, "pin_pitch_cm": True}},
    {"scenario": {**SAMPLE, "pin_pitch_cm": "1.25"}},
    {"scenario": {k: v for k, v in SAMPLE.items() if k != "pin_pitch_cm"}},
    {"scenario": SAMPLE, "include_processed": "true"},
])
def test_invalid_request(client, payload):
    assert client.post("/api/v2/predict", json=payload).status_code == 422


def test_auth_and_hidden_routes(client):
    for method, path in [
        ("GET", "/health"), ("GET", "/api/v2/model-info"), ("POST", "/api/v2/predict")
    ]:
        request = client.build_request(method, path, json={"scenario": SAMPLE} if method == "POST" else None)
        request.headers.pop("Authorization", None)
        assert client.send(request).status_code == 401
    assert client.get("/health", headers={"Authorization": "Bearer incorrect"}).status_code == 401
    for path in ["/docs", "/openapi.json", "/api/v1/model-info", "/models/xgb_keff.joblib"]:
        assert client.get(path).status_code == 404


def test_model_unavailable(monkeypatch, headers):
    def fail():
        raise ValueError("Unavailable model")
    monkeypatch.setattr(main_v2, "load_package", fail)
    with TestClient(main_v2.app, headers=headers) as c:
        assert c.get("/health").status_code == 503
        assert c.get("/api/v2/model-info").status_code == 503
        assert c.post("/api/v2/predict", json={"scenario": SAMPLE}).status_code == 503
