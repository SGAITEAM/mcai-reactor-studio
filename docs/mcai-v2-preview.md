# MCAI v2 local preparation / release checklist

The current DigitalOcean release is v1. Do not deploy this work until the local
visual review is complete and the quarantined v1 test is restored from Git.
No credentials belong in Git, static files, or console output.

## Private deployment inputs

The verified v2 package resides in `services/inference-package-v2/` (ignored).
Keep the full hash-verified package, including its hidden .gitignore, ledger,
model files, risk reference and manifest. The original ZIP SHA-256 is
`3438ed0210ac3a868e1bec6e1026659f3b99c99dd29796f8ca5f6c2e741ea1e2`.
The model manifest SHA-256 is
`048b05e5409c73b8fa54425e758bf240ec83335472c8a84aa8b8c8d50843c9da`.
Do not run build.py or train models during deployment.

The private research presentation bundle is `storage/app/research/v2/`:
`summary.json` and four verified-at-import waterfall figures. The summary
is based on the technical handoff report and the transferred CSV/check files;
it binds to the package version, model identity, dataset hash and manifest hash.
The hashes of imported SHAP CSVs record the local snapshot, not an independent
WSL checksum. The package, summary and figures must be transferred separately
from Git on release. Never put them under public/.

The 960-case OOF numbers describe the exploratory 15/85 ensemble; the separate
64-case primary test uses 50/50. Do not relabel the latter as a 15/85 test.
Scenario-level evidence is now imported into the private
`storage/app/research/v2/evaluation.json` (SHA-256
`da7b177655aac22b532af16577659de1f67eabdb9aeb48cc9a29607a43905d13`).
The importer `services/inference-api/deploy/import_v2_evaluation.py` validates
the WSL CSV scenario identities, data manifest, model hashes, splits, folds and
aggregate metrics without training or new inference. Transfer this snapshot
with the private presentation bundle. If absent or altered, graph display
fails closed instead of showing fabricated data.

## Local v2 preview

From the repository root, the existing v1 service settings remain untouched.
The ignored `services/inference-api/.runtime/v2-preview/service.json` is prepared
with API version v2, port 8002, private package path and the existing local
service key. Start the test service in a dedicated PowerShell window:

```powershell
& services/inference-api/.venv/Scripts/python.exe -B services/inference-api/serve.py --settings services/inference-api/.runtime/v2-preview/service.json
```

In the local Laravel .env only, set:

```dotenv
MCAI_INFERENCE_API_VERSION=v2
MCAI_INFERENCE_URL=http://127.0.0.1:8002
```

Keep the existing API key; do not print it. Clear the Laravel config cache with
`php artisan config:clear`, start Laragon as usual, sign in and check dashboard,
Model and Data, and Simulation Lab. Stop the Python preview with Ctrl+C.
Restore the previous local two configuration values (v1 / 8001) and clear config
cache again when returning to v1. Do not change the live .env during local review.

The visual scene is unchanged except for accepting the v2 observed pellet
diameter minimum (0.78 cm) in its input validation. V2 controls use the observed
pilot range, rather than the old UI defaults. The pressure input remains editable
and reports out-of-domain values without clamping. S6/S9 are uncalibrated relative
ranks, not failure probabilities or safety labels. The existing educational
energy reference is tied to the prediction's package version.

## Release and rollback (not performed)

1. Restore the quarantined original test file through a trusted Git checkout
   after Norton resolves the block. Do not commit its deletion.
2. Run the tests, review the dashboards and live Three.js view. Confirm model and
   presentation bundle checksums, authenticated prediction, and outage behavior.
3. Back up the live Laravel revision, private model bundle, research data,
   current .env and systemd service configuration. Keep the working v1 package.
4. Transfer code and private v2 inputs separately. Stop the existing inference
   unit before starting v2: the 1 GB Droplet must not run two model workers.
5. Point the existing single service to app.main_v2:app, keep loopback 127.0.0.1:8001,
   set MCAI_INFERENCE_V2_PACKAGE_DIR to the verified private package; retain the
   protected bearer key. Set Laravel API version v2 and keep URL on 8001. Clear
   and rebuild the config cache after switching.
6. Verify health, HTTPS, auth rejection, live predictions, raw visualization,
   RAM/swap, journal and outage behavior. If checks fail, stop v2, restore the
   backed-up v1 unit and v1 Laravel configuration; restart only v1.

Use `systemctl status mcai-inference`, `journalctl -u mcai-inference -n 50`,
`free -h` and `systemctl show mcai-inference -p MemoryCurrent -p MemoryPeak`
on the live Droplet after the eventual authorized release. Never display or log
the service key.
