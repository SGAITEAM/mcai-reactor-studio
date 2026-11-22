"""Frozen 512-scenario exploratory surrogate inference.

Input features are physical values in the documented units, not normalized values.
The returned field is RAW and may contain negative values. It is not a safety result.
"""
from __future__ import annotations

from collections.abc import Mapping
from pathlib import Path
import hashlib
import json

import joblib
import numpy as np

FEATURE_ORDER = (
    "u235_enrichment_wt_percent",
    "fuel_temperature_K",
    "moderator_temperature_K",
    "coolant_pressure_MPa",
    "elemental_boron_ppm",
    "pin_pitch_cm",
    "pellet_radius_cm",
    "insertion_percent",
)
SHAPE_ZYX = (20, 17, 17)


class Predictor:
    def __init__(self, package_dir: str | Path | None = None, verify_hashes: bool = True):
        root = Path(package_dir) if package_dir else Path(__file__).resolve().parents[1]
        manifest = json.loads((root / "model_manifest.json").read_text(encoding="utf-8"))
        if tuple(manifest["feature_order"]) != FEATURE_ORDER:
            raise ValueError("Feature schema mismatch")
        if verify_hashes:
            for name, expected in manifest["artifact_sha256"].items():
                actual = hashlib.sha256((root / "models" / name).read_bytes()).hexdigest()
                if actual != expected:
                    raise ValueError(f"Model checksum mismatch: {name}")
        self.xgb = joblib.load(root / "models" / "ensemble_keff_xgb_component.joblib")
        self.cat_k = joblib.load(root / "models" / "selected_k.joblib")
        self.cat_field = joblib.load(root / "models" / "selected_field.joblib")
        with np.load(root / "models" / "selected_field_pca.npz", allow_pickle=False) as pca:
            self.mean = pca["mean"].copy()
            self.basis = pca["basis"].copy()
        if self.mean.shape != (5780,) or self.basis.shape != (12, 5780):
            raise ValueError("PCA schema mismatch")

    @staticmethod
    def _matrix(scenarios):
        if isinstance(scenarios, Mapping):
            scenarios = [scenarios]
        rows = []
        for scenario in scenarios:
            if not isinstance(scenario, Mapping) or set(scenario) != set(FEATURE_ORDER):
                raise ValueError("Each scenario must contain exactly the eight named features")
            row = [scenario[name] for name in FEATURE_ORDER]
            if any(isinstance(value, bool) or not isinstance(value, (int, float)) for value in row):
                raise TypeError("Features must be numeric")
            rows.append(row)
        if not rows:
            raise ValueError("At least one scenario is required")
        x = np.asarray(rows, dtype=float)
        if not np.isfinite(x).all():
            raise ValueError("Features must be finite")
        return x

    def predict(self, scenarios):
        x = self._matrix(scenarios)
        k = (np.asarray(self.xgb.predict(x), dtype=float).reshape(-1)
             + np.asarray(self.cat_k.predict(x), dtype=float).reshape(-1)) / 2.0
        coefficients = np.asarray(self.cat_field.predict(x), dtype=float).reshape(-1, 12)
        field = (self.mean + coefficients @ self.basis).reshape(
            (-1, *SHAPE_ZYX), order="C")
        if not np.isfinite(k).all() or not np.isfinite(field).all():
            raise ValueError("Non-finite model prediction")
        return {"keff": k, "raw_normalized_kappa_fission_zyx": field,
                "status": "PROVISIONAL_EXPLORATORY"}
