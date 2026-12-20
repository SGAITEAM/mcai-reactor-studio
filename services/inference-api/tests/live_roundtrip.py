"""Live loopback smoke test. Requires serve.py and private local settings."""
from pathlib import Path
import hashlib
import http.client
import json
import sys

import numpy as np

SERVICE = Path(__file__).resolve().parents[1]
PACKAGE = SERVICE.parent / 'inference-package'
SETTINGS = json.loads((SERVICE / '.runtime/service.json').read_text(encoding='utf-8-sig'))
sys.path.insert(0, str(PACKAGE))
from mcai_inference import Predictor


def request(method, path, headers=None, payload=None):
    connection = http.client.HTTPConnection('127.0.0.1', SETTINGS['port'], timeout=30)
    try:
        connection.request(method, path, body=json.dumps(payload) if payload is not None else None,
                           headers={'Content-Type': 'application/json', **(headers or {})})
        response = connection.getresponse()
        return response.status, json.loads(response.read())
    finally:
        connection.close()


def main():
    manifest = json.loads((PACKAGE / 'model_manifest.json').read_text())
    for name, expected in manifest['artifact_sha256'].items():
        assert hashlib.sha256((PACKAGE / 'models' / name).read_bytes()).hexdigest() == expected
    key = SETTINGS['api_key']
    headers = {'Authorization': 'Bearer ' + key}
    assert request('GET', '/health')[0] == 401
    assert request('GET', '/health', {'Authorization': 'Bearer invalid'})[0] == 401
    assert request('GET', '/health', headers)[0] == 200
    # Recorded first dataset row from inference-package/README.md.
    scenario = dict(zip(manifest['feature_order'], [1.6, 566.483, 566.483, 15.51320325, 975.0, 1.25984, .39218, 50.0]))
    status, body = request('POST', '/api/v1/predict', headers, {'scenario': scenario})
    assert status == 200
    direct = Predictor(PACKAGE).predict(scenario)
    field = np.asarray(body['raw_normalized_kappa_fission_zyx'])
    np.testing.assert_array_equal(field, direct['raw_normalized_kappa_fission_zyx'][0])
    assert body['keff'] == float(direct['keff'][0])
    assert request('POST', '/api/v1/predict', headers, {'scenario': {}})[0] == 422
    result = {'keff': body['keff'], 'shape': list(field.shape), 'negative_voxels': int((field < 0).sum()),
              'max_keff_diff': 0.0, 'max_field_diff': 0.0,
              'status': body['status'], 'model_hashes_match': True, 'unauthorized': 401, 'invalid_input': 422}
    print(json.dumps(result))
    (SERVICE / '.runtime/live-result.json').write_text(json.dumps(result, indent=2), encoding='utf-8')


if __name__ == '__main__':
    main()
