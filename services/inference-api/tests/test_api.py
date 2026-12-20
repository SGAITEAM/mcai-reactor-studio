"""HTTP contract and real frozen-artifact smoke test."""
from pathlib import Path
import sys

from fastapi.testclient import TestClient
import pytest

sys.path.insert(0, str(Path(__file__).resolve().parents[1]))
from app import main

TEST_KEY = 'test-only-inference-service-key-32-characters'
AUTH_HEADERS = {'Authorization': f'Bearer {TEST_KEY}'}


@pytest.fixture(autouse=True)
def service_key(monkeypatch):
    monkeypatch.setenv('MCAI_INFERENCE_API_KEY', TEST_KEY)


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
    with TestClient(main.app, headers=AUTH_HEADERS) as test_client:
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
    with TestClient(main.app, headers=AUTH_HEADERS) as client:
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
    with TestClient(main.app, headers=AUTH_HEADERS) as client:
        client.get("/health")
        client.post("/api/v1/predict", json={"scenario": SAMPLE})
        client.post("/api/v1/predict", json={"scenario": SAMPLE})
    assert len(calls) == 1


def test_authentication_and_private_routes(client, monkeypatch):
    for path in ['/health', '/api/v1/model-info', '/api/v1/predict']:
        request = client.build_request('POST' if path.endswith('predict') else 'GET', path)
        request.headers.pop('Authorization', None)
        assert client.send(request).status_code == 401
    assert client.get('/health', headers={'Authorization': 'Bearer incorrect'}).status_code == 401
    assert client.get('/docs').status_code == 404
    assert client.get('/openapi.json').status_code == 404
    assert client.get('/models/selected_k.joblib').status_code == 404
    monkeypatch.delenv('MCAI_INFERENCE_API_KEY')
    assert client.get('/health').status_code == 503


def test_api_matches_frozen_predictor_without_field_changes(client):
    import numpy as np

    direct = main.app.state.predictor.predict(SAMPLE)
    body = client.post('/api/v1/predict', json={'scenario': SAMPLE}).json()
    assert body['keff'] == float(direct['keff'][0])
    np.testing.assert_array_equal(body['raw_normalized_kappa_fission_zyx'],
                                  direct['raw_normalized_kappa_fission_zyx'][0])
