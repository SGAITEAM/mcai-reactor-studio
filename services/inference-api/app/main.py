"""Local-only HTTP adapter for the frozen inference package."""
from __future__ import annotations

from contextlib import asynccontextmanager
from functools import lru_cache
import json
import logging
import os
from pathlib import Path
import sys
import secrets

from fastapi import Depends, FastAPI, HTTPException
from fastapi.security import HTTPAuthorizationCredentials, HTTPBearer

from .schemas import PredictRequest, PredictResponse

LOGGER = logging.getLogger(__name__)
DEFAULT_PACKAGE = Path(__file__).resolve().parents[2] / "inference-package"
bearer = HTTPBearer(auto_error=False)


def require_service_key(credentials: HTTPAuthorizationCredentials | None = Depends(bearer)):
    expected = os.environ.get("MCAI_INFERENCE_API_KEY", "")
    if len(expected) < 32:
        raise HTTPException(status_code=503, detail={"code": "SERVICE_NOT_CONFIGURED"})
    if credentials is None or not secrets.compare_digest(
        credentials.credentials.encode("utf-8"), expected.encode("utf-8")
    ):
        raise HTTPException(status_code=401, detail={"code": "UNAUTHORIZED"},
                            headers={"WWW-Authenticate": "Bearer"})


@lru_cache(maxsize=1)
def package_path() -> Path:
    return Path(os.environ.get("MCAI_INFERENCE_PACKAGE_DIR", str(DEFAULT_PACKAGE))).resolve()


def load_package():
    root = package_path()
    if str(root) not in sys.path:
        sys.path.insert(0, str(root))
    from mcai_inference import FEATURE_ORDER, Predictor

    manifest = json.loads((root / "model_manifest.json").read_text(encoding="utf-8"))
    if tuple(manifest["feature_order"]) != FEATURE_ORDER:
        raise ValueError("Manifest feature order differs from the model package")
    if manifest["status"] != "PROVISIONAL_EXPLORATORY":
        raise ValueError("Unexpected model status")
    predictor = Predictor(root, verify_hashes=True)
    return predictor, manifest


@asynccontextmanager
async def lifespan(app: FastAPI):
    app.state.predictor = None
    app.state.manifest = None
    app.state.load_error = None
    try:
        app.state.predictor, app.state.manifest = load_package()
    except Exception as exc:
        app.state.load_error = type(exc).__name__
        LOGGER.error("Inference package failed to load (%s)", type(exc).__name__)
    yield
    app.state.predictor = None
    app.state.manifest = None


app = FastAPI(title="MCAI Inference API", version="0.1.0", lifespan=lifespan,
              dependencies=[Depends(require_service_key)],
              docs_url=None, redoc_url=None, openapi_url=None)


def ready():
    if app.state.predictor is None or app.state.manifest is None:
        raise HTTPException(status_code=503, detail={"code": "MODEL_UNAVAILABLE", "message": "Model is not ready"})
    return app.state.predictor, app.state.manifest


@app.get("/health")
def health():
    if app.state.predictor is None:
        raise HTTPException(status_code=503, detail={"status": "unavailable", "code": "MODEL_UNAVAILABLE"})
    return {"status": "ready", "package_version": app.state.manifest["package_version"]}


@app.get("/api/v1/model-info")
def model_info():
    _, manifest = ready()
    return {
        "package_version": manifest["package_version"],
        "status": manifest["status"],
        "feature_order": manifest["feature_order"],
        "feature_units": {
            "u235_enrichment_wt_percent": "wt %", "fuel_temperature_K": "K",
            "moderator_temperature_K": "K", "coolant_pressure_MPa": "MPa",
            "elemental_boron_ppm": "ppm", "pin_pitch_cm": "cm",
            "pellet_radius_cm": "cm", "insertion_percent": "%",
        },
        "validated_input_ranges": None,
        "field_shape_zyx": manifest["field_shape_zyx"],
        "array_order": manifest["array_order"],
        "keff_method": manifest["keff"],
        "field_method": manifest["field"],
        "selection": manifest["selection"],
        "uncertainty": manifest["uncertainty"],
        "domain_of_applicability": manifest["domain_of_applicability"],
        "physical_acceptance": manifest["physical_acceptance"],
        "fuel_mask_policy": "Reference masks belong only to 512 recorded scenarios; none is applied to new predictions.",
    }


@app.post("/api/v1/predict", response_model=PredictResponse)
def predict(request: PredictRequest):
    predictor, manifest = ready()
    try:
        result = predictor.predict(request.scenario.model_dump())
        field = result["raw_normalized_kappa_fission_zyx"]
        if field.shape != (1, 20, 17, 17) or len(result["keff"]) != 1:
            raise ValueError("Unexpected prediction shape")
        return PredictResponse(
            keff=float(result["keff"][0]),
            raw_normalized_kappa_fission_zyx=field[0].tolist(),
            package_version=manifest["package_version"],
            status=result["status"],
        )
    except Exception as exc:
        LOGGER.error("Inference failed (%s)", type(exc).__name__)
        raise HTTPException(status_code=500, detail={"code": "INFERENCE_FAILED", "message": "Prediction failed"})
