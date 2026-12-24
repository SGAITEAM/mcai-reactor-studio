"""Deployment preparation keeps keys private and leaves unrelated settings intact."""
import importlib.util
import json
from pathlib import Path

import pytest


def preparer(tmp_path, monkeypatch):
    path = Path(__file__).resolve().parents[1] / 'deploy/prepare_local.py'
    spec = importlib.util.spec_from_file_location('prepare_local', path)
    module = importlib.util.module_from_spec(spec)
    spec.loader.exec_module(module)
    service = tmp_path / 'services/inference-api'
    (service / '.runtime').mkdir(parents=True)
    monkeypatch.setattr(module, '__file__', str(service / 'deploy/prepare_local.py'))
    return module, service


@pytest.mark.parametrize('url', ['', 'MCAI_INFERENCE_URL=http://127.0.0.1:8001\n'])
def test_prepare_is_idempotent_and_preserves_other_settings(tmp_path, monkeypatch, capsys, url):
    module, service = preparer(tmp_path, monkeypatch)
    dotenv = tmp_path / '.env'
    dotenv.write_text('APP_NAME=MCAI\n' + url + '\nAPP_LOCALE=tr\n', encoding='utf-8')
    module.main()
    first = dotenv.read_text()
    key = json.loads((service / '.runtime/service.json').read_text())['api_key']
    module.main()
    assert dotenv.read_text() == first
    assert first.count('MCAI_INFERENCE_API_KEY=') == 1
    assert '\nAPP_LOCALE=tr\n' in first
    assert 'MCAI_INFERENCE_URL=http://127.0.0.1:8001\n' in first
    assert key not in capsys.readouterr().out


def test_conflicting_keys_are_preserved_for_manual_review(tmp_path, monkeypatch):
    module, service = preparer(tmp_path, monkeypatch)
    dotenv = tmp_path / '.env'
    original = 'MCAI_INFERENCE_API_KEY=' + 'a' * 64 + '\n'
    dotenv.write_text(original)
    private = service / '.runtime/service.json'
    private.write_text(json.dumps({'api_key': 'b' * 64}))
    with pytest.raises(SystemExit, match='keys differ'):
        module.main()
    assert dotenv.read_text() == original
    assert json.loads(private.read_text())['api_key'] == 'b' * 64
