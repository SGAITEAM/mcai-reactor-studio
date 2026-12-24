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
    api_version = settings.get('api_version', 'v1')
    if api_version not in ('v1', 'v2'):
        raise SystemExit('Invalid API version.')
    os.environ['MCAI_INFERENCE_TRACE'] = '1' if settings.get('trace_requests') is True else '0'
    if settings.get('package_dir'):
        os.environ['MCAI_INFERENCE_V2_PACKAGE_DIR' if api_version == 'v2' else 'MCAI_INFERENCE_PACKAGE_DIR'] = settings['package_dir']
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
            'console': {'class': 'logging.StreamHandler', 'stream': 'ext://sys.stderr',
                        'formatter': 'default'},
        },
        'root': {'handlers': ['file'], 'level': 'INFO'},
        'loggers': {'uvicorn': {'handlers': ['file', 'console'], 'level': 'INFO', 'propagate': False},
                    'uvicorn.error': {'level': 'INFO'},
                    'uvicorn.access': {'handlers': [], 'propagate': False}},
    }
    uvicorn.run('app.main_v2:app' if api_version == 'v2' else 'app.main:app',
                host='127.0.0.1', port=port, workers=1,
                access_log=False, proxy_headers=False, log_config=log_config)


if __name__ == '__main__':
    main()
