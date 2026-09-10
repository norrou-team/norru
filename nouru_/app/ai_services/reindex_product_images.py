"""Batch-index active NOURU product images for visual search."""
from __future__ import annotations

import json
import math

from . import config, db, embeddings


def main() -> None:
    with db.cursor() as cur:
        cur.execute(
            """
            SELECT p.p_id, p.p_featured_photo
            FROM tbl_product p
            WHERE p.p_is_active = 1
              AND p.p_featured_photo IS NOT NULL
              AND TRIM(p.p_featured_photo) <> ''
            ORDER BY p.p_id
            """
        )
        products = cur.fetchall() or []

    resolved = []
    for product in products:
        image = embeddings._load_image(product["p_featured_photo"])
        if image is not None:
            resolved.append((int(product["p_id"]), product["p_featured_photo"], image))

    if not resolved:
        print("[NOURU AI] Aucune image produit locale n'a pu etre resolue.")
        return

    model = embeddings.get_model()
    batch_size = 8
    indexed = 0
    for offset in range(0, len(resolved), batch_size):
        batch = resolved[offset:offset + batch_size]
        vectors = model.encode(
            [item[2] for item in batch],
            batch_size=batch_size,
            convert_to_numpy=True,
            normalize_embeddings=True,
            show_progress_bar=False,
        )
        with db.cursor() as cur:
            for (product_id, source, _image), vector in zip(batch, vectors):
                values = vector.tolist()
                norm = math.sqrt(sum(float(value) ** 2 for value in values))
                cur.execute(
                    """
                    INSERT INTO tbl_product_embeddings
                        (product_id, image_embedding, embedding_dim, model_name, image_norm, source_image, status)
                    VALUES (%s, %s, %s, %s, %s, %s, 'ready')
                    ON DUPLICATE KEY UPDATE
                        image_embedding = VALUES(image_embedding),
                        embedding_dim = VALUES(embedding_dim),
                        image_norm = VALUES(image_norm),
                        source_image = VALUES(source_image),
                        status = 'ready',
                        error_message = NULL,
                        updated_at = CURRENT_TIMESTAMP
                    """,
                    (product_id, json.dumps(values), len(values), config.MODEL_NAME, norm, source),
                )
                indexed += 1
        print(f"[NOURU AI] Images indexees: {indexed}/{len(resolved)}")

    print(f"[NOURU AI] Index visuel pret: {indexed} produits.")


if __name__ == "__main__":
    main()
