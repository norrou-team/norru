"""
NOURU AI Services - Worker asynchrone.

Boucle infinie qui consomme tbl_ai_jobs et exécute le pipeline.
À lancer en service (NSSM/Task scheduler/systemd) :
    python -m ai_services.worker
"""
from __future__ import annotations

import socket
import time
import uuid

from loguru import logger

from . import config, db
from .pipeline import process_product


WORKER_ID = f"{socket.gethostname()}-{uuid.uuid4().hex[:8]}"


def run():
    logger.add(str(config.LOG_DIR / "worker.log"),
               rotation="10 MB", retention=5, level=config.LOG_LEVEL)
    logger.info(f"NOURU AI worker started id={WORKER_ID} poll={config.WORKER_POLL_INTERVAL}s")
    while True:
        try:
            job = db.claim_next_job(WORKER_ID)
        except Exception as e:
            logger.exception(f"claim_job error: {e}")
            time.sleep(5)
            continue

        if not job:
            time.sleep(config.WORKER_POLL_INTERVAL)
            continue

        jid = job["id"]
        pid = job["product_id"]
        logger.info(f"job {jid} → process product {pid} (attempt {job['attempts']})")
        try:
            process_product(pid)
            db.mark_job_done(jid)
            logger.info(f"job {jid} done")
        except Exception as e:
            retry = job["attempts"] < job["max_attempts"]
            logger.exception(f"job {jid} failed: {e} (retry={retry})")
            db.mark_job_failed(jid, str(e), retry=retry)


if __name__ == "__main__":
    run()
