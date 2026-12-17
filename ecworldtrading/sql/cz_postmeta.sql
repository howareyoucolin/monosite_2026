CREATE TABLE IF NOT EXISTS cz_postmeta (
    post_id BIGINT UNSIGNED NOT NULL,
    price DECIMAL(10, 2) UNSIGNED DEFAULT NULL,
    item_number VARCHAR(64) DEFAULT NULL,
    product_images JSON DEFAULT NULL,
    PRIMARY KEY (post_id),
    FOREIGN KEY (post_id) REFERENCES wp_posts (ID) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Copy the demo item numbers once without overwriting values entered in the editor.
INSERT INTO cz_postmeta (post_id, item_number)
SELECT posts.ID, LEFT(MAX(meta.meta_value), 64)
FROM wp_posts AS posts
JOIN wp_postmeta AS meta ON meta.post_id = posts.ID AND meta.meta_key = 'ecwt_item_number'
LEFT JOIN cz_postmeta AS details ON details.post_id = posts.ID
WHERE posts.post_type = 'ecwt_product' AND details.post_id IS NULL
GROUP BY posts.ID;
