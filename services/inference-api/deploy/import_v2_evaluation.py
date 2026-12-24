"""Import existing WSL research CSVs; no inference, OpenMC or model training."""
from collections import Counter
from pathlib import Path
import csv
import hashlib
import json
import math
import statistics

ROOT = Path(__file__).resolve().parents[3]
SOURCE = ROOT / "services/inference-api/.runtime/v2-transfer/evaluation"
PRIVATE = ROOT / "storage/app/research/v2"
PACKAGE = ROOT / "services/inference-package-v2"


def digest(path):
    return hashlib.sha256(path.read_bytes()).hexdigest()


def read_csv(name):
    with (SOURCE / name).open(encoding="utf-8-sig", newline="") as stream:
        return list(csv.DictReader(stream))


def number(value):
    n = float(value)
    if not math.isfinite(n):
        raise ValueError("Non-finite research number")
    return n


def main():
    summary = json.loads((PRIVATE / "summary.json").read_text(encoding="utf-8"))
    package = json.loads((PACKAGE / "model_manifest.json").read_text(encoding="utf-8"))
    data = json.loads((SOURCE / "manifest.json").read_text(encoding="utf-8"))
    evaluation = json.loads((SOURCE / "evaluation_manifest.json").read_text(encoding="utf-8"))
    data_sha = digest(SOURCE / "manifest.json")
    assert digest(PACKAGE / "model_manifest.json") == summary["manifest_sha256"]
    assert data_sha == summary["dataset_manifest_sha256"] == evaluation["data_manifest_sha256"]
    assert data["output_sha256"]["development.npz"] == package["source_dataset_sha256"]
    assert digest(SOURCE / "scenarios.csv") == data["output_sha256"]["scenarios.csv"]
    assert data["feature_order"] == package["feature_order"]
    assert (data["development_count"], data["final_test_count"]) == (960, 64)
    assert evaluation["final_test_count"] == 64
    for name, sha in evaluation["new_model_sha256"].items():
        assert package["artifact_sha256"][name] == sha
    features = package["feature_order"]
    scenarios = read_csv("scenarios.csv")
    by_id = {row["scenario_id"]: row for row in scenarios}
    assert len(scenarios) == len(by_id) == 1024
    assert Counter(row["analysis_split"] for row in scenarios) == {"development": 960, "final_test": 64}
    assert len({tuple(number(row[k]) for k in features) for row in scenarios}) == 1024
    oof = read_csv("oof_predictions.csv")
    test = read_csv("paired_errors.csv")
    assert len(oof) == 960 and len(test) == 64
    assert {r["scenario_id"] for r in oof} == {k for k, r in by_id.items() if r["analysis_split"] == "development"}
    assert {r["scenario_id"] for r in test} == {k for k, r in by_id.items() if r["analysis_split"] == "final_test"}
    assert Counter(int(row["fold"]) for row in oof) == {i: 192 for i in range(1, 6)}

    def base(row, reference, predicted, field):
        k = row["scenario_id"]
        reference, predicted, field = number(reference), number(predicted), number(field)
        assert field >= 0
        return {"scenario_id": k, "reference_keff": reference, "predicted_keff": predicted,
                "absolute_error": abs(predicted-reference), "field_relative_l2": field,
                "features": {name: number(by_id[k][name]) for name in features}}

    dev_records = []
    for row in oof:
        x, c = number(row["k_xgb"]), number(row["k_catboost"])
        # The stored 50/50 prediction can include float32 arithmetic rounding.
        assert abs((x+c)/2-number(row["k_half"])) < 1e-7
        record = base(row, row["k_true"], .15*x+.85*c, row["field_catboost_l2"])
        record["fold"] = int(row["fold"])
        dev_records.append(record)
    test_records = []
    for row in test:
        record = base(row, row["k_openmc"], row["new_k_50_50"], row["new_field_catboost_l2"])
        assert abs(record["features"]["insertion_percent"]-number(row["insertion_percent"])) < 1e-9
        old_k = number(row["old_k_50_50"])
        old_field = number(row["old_field_catboost_l2"])
        assert old_field >= 0
        record.update(old_predicted_keff=old_k,
                      old_absolute_error=abs(old_k-record["reference_keff"]),
                      old_field_relative_l2=old_field)
        test_records.append(record)

    mean = lambda records, key: statistics.mean(r[key] for r in records)
    metrics = {
        "oof_keff_mae": mean(dev_records, "absolute_error"),
        "oof_field_relative_l2": mean(dev_records, "field_relative_l2"),
        "test_keff_mae": mean(test_records, "absolute_error"),
        "test_field_relative_l2": mean(test_records, "field_relative_l2"),
        "old_test_keff_mae": mean(test_records, "old_absolute_error"),
        "old_test_field_relative_l2": mean(test_records, "old_field_relative_l2"),
    }
    expected = [summary["oof"]["keff_mae"], summary["oof"]["field_relative_l2"],
                summary["independent_primary"]["new_keff_mae"], summary["independent_primary"]["new_field_relative_l2"],
                summary["independent_primary"]["old_keff_mae"], summary["independent_primary"]["old_field_relative_l2"]]
    assert all(abs(a-b) <= 0.0000005 for a, b in zip(metrics.values(), expected))
    compare = {row["model"]: row for row in read_csv("model_comparison.csv")}
    for model, column, key in (
        ("old_50_50", "mae", "old_test_keff_mae"), ("new_50_50", "mae", "test_keff_mae"),
        ("old_pca12_catboost", "relative_l2_mean", "old_test_field_relative_l2"),
        ("new_pca12_catboost", "relative_l2_mean", "test_field_relative_l2")
    ):
        assert abs(number(compare[model][column])-metrics[key]) < 1e-12
    bootstrap = [row for row in read_csv("paired_bootstrap_results.csv") if row["priority"] == "primary"]
    assert len(bootstrap) == 2
    for row in bootstrap:
        assert int(row["n_scenarios"]) == 64
        assert int(row["bootstrap_samples"]) == 10000
        prefix = "keff_mae" if row["target"] == "keff" else "field_relative_l2"
        assert abs(number(row["old_mean_error"])-metrics["old_test_"+prefix]) < 1e-12
        assert abs(number(row["new_mean_error"])-metrics["test_"+prefix]) < 1e-12
    report = {
        "package_version": package["package_version"], "model_version": package["model_version"],
        "manifest_sha256": summary["manifest_sha256"], "dataset_manifest_sha256": data_sha,
        "source_dataset_sha256": package["source_dataset_sha256"], "source": "WSL mcai_1024_training_v1",
        "source_sha256": {p.name:digest(p) for p in sorted(SOURCE.iterdir()) if p.is_file()},
        "split_labels": {"cv_oof": "960 OOF · %15/%85 (keşifsel)", "independent_test": "64 birincil test · %50/%50 (sabit)"},
        "metrics": metrics, "splits": {"cv_oof": dev_records, "independent_test": test_records},
    }
    target = PRIVATE / "evaluation.json"
    serialized = json.dumps(report, ensure_ascii=False, separators=(",", ":"))
    if target.exists():
        assert target.read_text(encoding="utf-8") == serialized, "Existing evaluation differs; review before replacement"
    else:
        target.write_text(serialized, encoding="utf-8")
    print("Verified 1024 unique cases; 960 OOF, 64 separate test; all metrics match.")
    print(json.dumps(metrics, indent=2))
    print("Private evaluation SHA-256:", digest(target))


if __name__ == "__main__":
    main()
