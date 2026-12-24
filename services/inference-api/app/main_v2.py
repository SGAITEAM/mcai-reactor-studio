"""Separate, authenticated HTTP adapter for the frozen v0.2.0 package."""
from contextlib import asynccontextmanager
import logging
import os
from pathlib import Path
import sys
import time

from fastapi import Depends, FastAPI, HTTPException

from .main import require_service_key
from .schemas import Scenario
from .schemas_v2 import PredictRequestV2, PredictResponseV2

LOGGER = logging.getLogger(__name__)
DEFAULT_PACKAGE = Path(__file__).resolve().parents[2] / "inference-package-v2"


def load_package():
    root = Path(os.environ.get("MCAI_INFERENCE_V2_PACKAGE_DIR", str(DEFAULT_PACKAGE))).resolve()
    if str(root) not in sys.path:
        sys.path.insert(0, str(root))
    from mcai_inference_v2 import Predictor

    predictor = Predictor(root, verify_hashes=True)
    manifest = predictor.meta
    if (
        manifest["package_version"] != "0.2.0"
        or manifest["model_version"] != "mcai_1024_development_960_v1"
        or manifest["status"] != "PROVISIONAL_EXPLORATORY"
        or manifest["feature_order"] != list(Scenario.model_fields)
        or manifest["field_shape_zyx"] != [20, 17, 17]
        or manifest["field_order"] != "C"
        or manifest["physical_acceptance"] != "NOT_ASSESSED"
    ):
        raise ValueError("Unexpected v2 model contract")
    return predictor, manifest


@asynccontextmanager
async def lifespan(app: FastAPI):
    app.state.predictor = app.state.manifest = None
    try:
        app.state.predictor, app.state.manifest = load_package()
    except Exception as exc:
        LOGGER.error("V2 inference package failed to load (%s)", type(exc).__name__)
    yield
    app.state.predictor = app.state.manifest = None


app = FastAPI(
    title="MCAI Inference API v2", version="0.2.0", lifespan=lifespan,
    dependencies=[Depends(require_service_key)],
    docs_url=None, redoc_url=None, openapi_url=None,
)


@app.middleware("http")
async def trace_local_requests(request, call_next):
    start = time.perf_counter()
    response = await call_next(request)
    if os.environ.get("MCAI_INFERENCE_TRACE") == "1":
        # Only fixed paths; never log headers, request bodies or query strings.
        path = request.url.path
        if path in ("/health", "/api/v2/model-info", "/api/v2/predict"):
            logging.getLogger("uvicorn.error").info(
                "%s %s -> %d (%.1f ms)",
                request.method, path, response.status_code,
                (time.perf_counter() - start) * 1000,
            )
    return response


def ready():
    if app.state.predictor is None or app.state.manifest is None:
        raise HTTPException(status_code=503, detail={"code": "MODEL_UNAVAILABLE"})
    return app.state.predictor, app.state.manifest


@app.get("/health")
def health():
    _, manifest = ready()
    return {
        "status": "ready",
        "package_version": manifest["package_version"],
        "model_version": manifest["model_version"],
    }


@app.get("/api/v2/model-info")
def model_info():
    _, m = ready()
    return {
        "package_version": m["package_version"],
        "model_version": m["model_version"],
        "status": m["status"],
        "feature_order": m["feature_order"],
        "feature_units": dict(zip(m["feature_order"], m["feature_units"])),
        "observed_development_min": m["observed_development_min"],
        "observed_development_max": m["observed_development_max"],
        "validated_input_ranges": None,
        "field_shape_zyx": m["field_shape_zyx"],
        "array_order": m["field_order"],
        "field_target": m["field_target"],
        "keff_method": m["keff"],
        "field_method": m["field_primary"],
        "field_auxiliary": m["field_auxiliary"],
        "risk": m["risk"],
        "risk_warning": m["risk_warning"],
        "scope_note": m["scope_note"],
        "uncertainty": None,
        "domain_of_applicability": None,
        "physical_acceptance": m["physical_acceptance"],
    }


@app.post("/api/v2/predict", response_model=PredictResponseV2)
def predict(request: PredictRequestV2):
    predictor, m = ready()
    try:
        r = predictor.predict(request.scenario.model_dump(), include_processed=request.include_processed)
        raw = r["raw_normalized_kappa_fission_zyx"]
        if raw.shape != (1, 20, 17, 17) or len(r["keff"]) != 1:
            raise ValueError("Unexpected prediction shape")
        processed = r.get("postprocessed_nonnegative_normalized_kappa_fission_zyx")
        if processed is not None and processed.shape != raw.shape:
            raise ValueError("Unexpected processed shape")
        return PredictResponseV2(
            keff=float(r["keff"][0]),
            raw_normalized_kappa_fission_zyx=raw[0].tolist(),
            postprocessed_nonnegative_normalized_kappa_fission_zyx=(
                processed[0].tolist() if processed is not None else None
            ),
            package_version=m["package_version"],
            model_version=r["model_version"],
            status=r["model_status"],
            negative_voxel_count=int(r["negative_voxel_count"][0]),
            negative_magnitude=float(r["negative_magnitude"][0]),
            risk_indicators=r["risk_indicators"][0],
            feature_domain_information=r["feature_domain_information"][0],
            physical_acceptance=m["physical_acceptance"],
        )
    except Exception as exc:
        LOGGER.error("V2 inference failed (%s)", type(exc).__name__)
        raise HTTPException(status_code=500, detail={"code": "INFERENCE_FAILED"}) from None
