"""Compare portable inference to the research team's frozen model artifacts.

This deliberately does not import run.py: that training script imports Optuna
and its training helpers at module import time. Reference predictions here use
the original research joblib models and PCA NPZ, never the package's predictor.
"""
from importlib.util import find_spec
from pathlib import Path
import csv
import hashlib
import json
import sys

import joblib
import numpy as np

missing = [name for name in ("numpy", "joblib", "sklearn", "xgboost", "catboost")
           if find_spec(name) is None]
if missing:
    raise SystemExit(
        "Missing inference dependencies: " + ", ".join(missing)
        + ". Create a separate Python 3.11 environment and install "
        + "exports/mcai-inference/requirements.txt; see README.md.")

ROOT = Path(__file__).resolve().parents[3]
PACKAGE = Path(__file__).resolve().parents[1]
SOURCE = ROOT / "research/model_512_optimization_v1"
DATA = ROOT / "datasets/v2_512_combined_v1"
sys.path.insert(0, str(PACKAGE))
from mcai_inference import FEATURE_ORDER, Predictor


def sha256(path):
    digest = hashlib.sha256()
    with path.open("rb") as stream:
        for chunk in iter(lambda: stream.read(1024 * 1024), b""):
            digest.update(chunk)
    return digest.hexdigest()


def read_csv(name):
    with (DATA / name).open(newline="", encoding="utf-8") as stream:
        return list(csv.DictReader(stream))


manifest = json.loads((DATA / "dataset_manifest.json").read_text(encoding="utf-8"))
assert manifest["scenario_count"] == 512
assert manifest["state"] == "PROVISIONAL_EXPLORATORY"
for filename, expected in manifest["output_sha256"].items():
    assert sha256(DATA / filename) == expected, filename

research_results = json.loads((SOURCE / "results.json").read_text(encoding="utf-8"))
assert tuple(research_results["feature_order"]) == FEATURE_ORDER
assert research_results["dataset_manifest_sha256"] == sha256(DATA / "dataset_manifest.json")
rows = read_csv("scenarios.csv")
targets = read_csv("targets_keff.csv")
ids = [row["scenario_id"] for row in rows]
assert len(ids) == 512 and len(set(ids)) == 512
assert ids == [row["scenario_id"] for row in targets]
split = json.loads((DATA / "splits.json").read_text(encoding="utf-8"))
assert [len(split[key]) for key in ("train", "calibration", "test")] == [464, 25, 23]
assert set(split["train"]).isdisjoint(split["calibration"])
assert set(split["train"]).isdisjoint(split["test"])
assert set(split["calibration"]).isdisjoint(split["test"])
assert set(ids) == set(split["train"] + split["calibration"] + split["test"])
index = {sid: i for i, sid in enumerate(ids)}
cal = np.asarray([index[sid] for sid in split["calibration"]], dtype=int)
x = np.asarray([[float(row[name]) for name in FEATURE_ORDER] for row in rows], dtype=float)
k = np.asarray([float(row["k_mean"]) for row in targets], dtype=float)
with np.load(DATA / "fields.npz", allow_pickle=False) as fields:
    truth = fields["target_normalized_kappa"][cal].copy()
    fuel_mask = (fields["fuel_volume_fraction"][cal] > 0)
assert truth.shape == (25, 20, 17, 17)
assert np.allclose(truth.sum(axis=(1, 2, 3)), 1, atol=1e-10, rtol=0)
assert not np.any(truth < 0) and not np.any(truth[~fuel_mask] != 0)

predictor = Predictor(PACKAGE)
scenarios = [dict(zip(FEATURE_ORDER, map(float, x[i]))) for i in cal]
actual = predictor.predict(scenarios)

# Independently load the ORIGINAL research artifacts, following finalize.py
# and verify_saved.py. Do not reuse package-loaded models or PCA coefficients.
source_xgb = joblib.load(SOURCE / "ensemble_keff_xgb_component.joblib")
source_cat_k = joblib.load(SOURCE / "selected_k.joblib")
source_cat_field = joblib.load(SOURCE / "selected_field.joblib")
reference_k = (source_xgb.predict(x[cal]) + source_cat_k.predict(x[cal])) / 2
with np.load(SOURCE / "selected_field_pca.npz", allow_pickle=False) as pca:
    reference_field = (pca["mean"] + source_cat_field.predict(x[cal]) @ pca["basis"]
                       ).reshape(-1, 20, 17, 17)

np.testing.assert_allclose(actual["keff"], reference_k, rtol=0, atol=1e-12)
np.testing.assert_allclose(actual["raw_normalized_kappa_fission_zyx"],
                           reference_field, rtol=0, atol=1e-12)
selection = json.loads((SOURCE / "final_selection.json").read_text(encoding="utf-8"))
reference_mae = float(np.abs(reference_k - k[cal]).mean())
difference = np.where(fuel_mask, reference_field - truth, 0).reshape(25, -1)
denominator = np.where(fuel_mask, truth, 0).reshape(25, -1)
reference_rel_l2 = float(np.mean(np.linalg.norm(difference, axis=1)
                                 / np.linalg.norm(denominator, axis=1)))
np.testing.assert_allclose(reference_mae, selection["keff"]["calibration_mae"],
                           rtol=0, atol=1e-12)
np.testing.assert_allclose(reference_rel_l2,
                           selection["field"]["calibration_relative_l2"],
                           rtol=0, atol=1e-12)
with np.load(PACKAGE / "fuel_masks_reference.npz", allow_pickle=False) as ref:
    assert np.array_equal(ref["mask"][cal], fuel_mask)
    assert [value.decode("ascii") for value in ref["scenario_id"][cal]] == list(split["calibration"])

print(json.dumps({
    "cases": len(cal),
    "max_k_diff": float(np.max(np.abs(actual["keff"] - reference_k))),
    "max_field_diff": float(np.max(np.abs(
        actual["raw_normalized_kappa_fission_zyx"] - reference_field))),
    "calibration_keff_mae": reference_mae,
    "calibration_field_relative_l2": reference_rel_l2,
}, indent=2))


