"""Initialize private local settings without printing service credentials."""
from pathlib import Path
import json
import re
import secrets
import tempfile
import os


def main():
    service = Path(__file__).resolve().parents[1]
    root = service.parents[1]
    runtime = service / '.runtime'
    if not runtime.is_dir():
        raise SystemExit('Run initialize-local.ps1 to create the restricted runtime directory.')
    dotenv = root / '.env'
    text = dotenv.read_text(encoding='utf-8-sig')
    match = re.search(r'^MCAI_INFERENCE_API_KEY=(.*)$', text, re.MULTILINE)
    existing_key = match.group(1).strip().strip('"\'') if match else ''
    settings_path = runtime / 'service.json'
    settings = json.loads(settings_path.read_text(encoding='utf-8-sig')) if settings_path.exists() else {}
    private_key = settings.get('api_key', '')
    if private_key and existing_key and private_key != existing_key:
        raise SystemExit('Service and Laravel keys differ. Reconcile private configuration manually.')
    key = private_key or existing_key or secrets.token_hex(32)
    if len(key) < 32 or not re.fullmatch(r'[A-Za-z0-9_-]+', key):
        raise SystemExit('Configured key must contain at least 32 URL-safe characters.')
    settings.update(api_key=key, package_dir=str(service.parent / 'inference-package'))
    settings.setdefault('port', 8001)
    settings_path.write_text(json.dumps(settings, indent=2), encoding='utf-8')
    line = 'MCAI_INFERENCE_API_KEY=' + key
    updated = re.sub(r'^MCAI_INFERENCE_API_KEY=.*$', line, text, flags=re.MULTILINE) if match else text.rstrip() + '\n' + line + '\n'
    local_url = f"MCAI_INFERENCE_URL=http://127.0.0.1:{settings['port']}"
    updated = re.sub(r'^MCAI_INFERENCE_URL=http://127\.0\.0\.1:800[12][ \t]*$', local_url, updated, flags=re.MULTILINE)
    if not re.search(r'^MCAI_INFERENCE_URL=', updated, re.MULTILINE):
        updated = updated.rstrip() + '\n' + local_url + '\n'
    if updated != text:
        with tempfile.NamedTemporaryFile(mode='w', encoding='utf-8', dir=runtime, prefix='.env.', delete=False) as file:
            file.write(updated)
            temporary = file.name
        try:
            os.replace(temporary, dotenv)
        finally:
            if Path(temporary).exists():
                Path(temporary).unlink()
    print('Private service settings and Laravel key are ready. No key was printed.')


if __name__ == '__main__':
    main()
