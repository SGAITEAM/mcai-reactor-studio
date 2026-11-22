"""HTTP contract and real frozen-artifact smoke test."""
from pathlib import Path
import sys

from fastapi.testclient import TestClient
import pytest

sys.path.insert(0, str(Path(__file__).resolve().parents[1]))
from app import main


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
def client():
    with TestClient(main.app) as test_client:
        yield test_client


def test_real_artifacts_and_prediction(client):
    assert client.get("/health").json() == {"status": "ready", "package_version": "0.1.0"}
    info = client.get("/api/v1/model-info")
    assert info.status_code == 200
    assert info.json()["validated_input_ranges"] is None
    assert info.json()["feature_order"] == list(SAMPLE)
    response = client.post("/api/v1/predict", json={"scenario": SAMPLE})
    assert response.status_code == 200, response.text
    body = response.json()
    assert body["status"] == "PROVISIONAL_EXPLORATORY"
    assert isinstance(body["keff"], float)
    assert body["field_shape_zyx"] == [20, 17, 17]
    assert len(body["raw_normalized_kappa_fission_zyx"]) == 20
    assert all(len(layer) == 17 and all(len(row) == 17 for row in layer)
               for layer in body["raw_normalized_kappa_fission_zyx"])
    assert body["uncertainty"] is None


@pytest.mark.parametrize("scenario", [
    {key: value for key, value in SAMPLE.items() if key != "pin_pitch_cm"},
    {**SAMPLE, "unexpected": 1},
    {**SAMPLE, "pin_pitch_cm": "1.25"},
    {**SAMPLE, "pin_pitch_cm": True},
    {**SAMPLE, "pin_pitch_cm": None},
])
def test_invalid_inputs(client, scenario):
    assert client.post("/api/v1/predict", json={"scenario": scenario}).status_code == 422


def test_unavailable_model(monkeypatch):
    def fail():
        raise ValueError("missing trusted model")

    monkeypatch.setattr(main, "load_package", fail)
    with TestClient(main.app) as client:
        assert client.get("/health").status_code == 503
        assert client.get("/api/v1/model-info").status_code == 503
        assert client.post("/api/v1/predict", json={"scenario": SAMPLE}).status_code == 503


def test_load_once(monkeypatch):
    original = main.load_package
    calls = []

    def counted():
        calls.append(True)
        return original()

    monkeypatch.setattr(main, "load_package", counted)
    with TestClient(main.app) as client:
        client.get("/health")
        client.post("/api/v1/predict", json={"scenario": SAMPLE})
        client.post("/api/v1/predict", json={"scenario": SAMPLE})
    assert len(calls) == 1
