"""Single-process, loopback-only Windows deployment entry point."""
from pathlib import Path
import argparse
import json
import os

import uvicorn


def main():
    parser = argparse.ArgumentParser()
    parser.add_argument('--settings', type=Path, required=True)
    args = parser.parse_args()
    settings_path = args.settings.resolve(strict=True)
    settings = json.loads(settings_path.read_text(encoding='utf-8-sig'))
    key = settings['api_key']
    if not isinstance(key, str) or len(key) < 32 or key.strip() != key:
        raise SystemExit('Service key is missing or invalid.')
    os.environ['MCAI_INFERENCE_API_KEY'] = key
    if settings.get('package_dir'):
        os.environ['MCAI_INFERENCE_PACKAGE_DIR'] = settings['package_dir']
    port = settings.get('port', 8001)
    if not isinstance(port, int) or not 1024 <= port <= 65535:
        raise SystemExit('Invalid local service port.')
    runtime = settings_path.parent
    log_config = {
        'version': 1,
        'disable_existing_loggers': False,
        'formatters': {'default': {'format': '%(asctime)s %(levelname)s %(name)s %(message)s'}},
        'handlers': {
            'file': {'class': 'logging.handlers.RotatingFileHandler',
                     'filename': str(runtime / 'api.log'), 'maxBytes': 2_000_000,
                     'backupCount': 3, 'encoding': 'utf-8', 'formatter': 'default'},
        },
        'root': {'handlers': ['file'], 'level': 'INFO'},
        'loggers': {'uvicorn': {'handlers': ['file'], 'level': 'INFO', 'propagate': False},
                    'uvicorn.error': {'level': 'INFO'},
                    'uvicorn.access': {'handlers': [], 'propagate': False}},
    }
    uvicorn.run('app.main:app', host='127.0.0.1', port=port, workers=1,
                access_log=False, proxy_headers=False, log_config=log_config)


if __name__ == '__main__':
    main()
