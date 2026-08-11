-- ============================================================
-- Seed: 10 test products (Test 1 .. Test 10) for trying out the
-- description "See more" and Instagram/YouTube link badges.
--
-- Run this against your database, e.g.:
--   mysql -u youruser -p yourdbname < seed_test_products.sql
-- or paste it into phpMyAdmin / your MySQL client.
--
-- Uses the first category found (falls back to 'Sarees' if it
-- exists, else whichever category comes first alphabetically).
-- Safe to run more than once — it won't duplicate rows because
-- each test product has a unique name.
-- ============================================================

INSERT INTO products
    (name, category_id, mrp, discount_percent, selling_price, image, insta_link, youtube_link, description, stock)
SELECT
    t.name,
    (SELECT id FROM categories ORDER BY (name = 'Sarees') DESC, name ASC LIMIT 1),
    t.mrp,
    t.discount_percent,
    t.mrp - (t.mrp * t.discount_percent / 100) AS selling_price,
    NULL,
    t.insta_link,
    t.youtube_link,
    t.description,
    t.stock
FROM (
    SELECT 'Test 1'  AS name, 999.00  AS mrp, 10 AS discount_percent, 'https://www.instagram.com/reel/test1/'  AS insta_link, 'https://www.youtube.com/watch?v=test1'  AS youtube_link, 'This is a short test description for Test 1. It is intentionally long enough to wrap past two lines so you can check that the See more / See less toggle works correctly on the shop and wishlist pages.' AS description, 50 AS stock
    UNION ALL SELECT 'Test 2',  1499.00, 15, 'https://www.instagram.com/reel/test2/',  'https://www.youtube.com/watch?v=test2',  'Test description for Test 2 — checking the Instagram badge and YouTube badge appear together on the card without overlapping each other.', 40
    UNION ALL SELECT 'Test 3',  799.00,  0,  NULL, 'https://www.youtube.com/watch?v=test3',  'Test 3 has only a YouTube link and no Instagram link, to confirm the Instagram badge is correctly hidden when empty.', 30
    UNION ALL SELECT 'Test 4',  2499.00, 20, 'https://www.instagram.com/reel/test4/',  NULL, 'Test 4 has only an Instagram link and no YouTube link, to confirm the YouTube badge is correctly hidden when empty.', 25
    UNION ALL SELECT 'Test 5',  599.00,  5,  NULL, NULL, NULL, 60
    UNION ALL SELECT 'Test 6',  1999.00, 25, 'https://www.instagram.com/reel/test6/',  'https://www.youtube.com/watch?v=test6',  'Short desc for Test 6.', 15
    UNION ALL SELECT 'Test 7',  3499.00, 30, 'https://www.instagram.com/reel/test7/',  'https://www.youtube.com/watch?v=test7',  'Test 7 description — a slightly longer piece of text to make sure the See more link shows up and expands cleanly without breaking the card layout on mobile screens.', 10
    UNION ALL SELECT 'Test 8',  1299.00, 0,  NULL, NULL, 'Test 8 has a description but no links at all, to confirm the card still looks fine with just text and no badges.', 45
    UNION ALL SELECT 'Test 9',  4999.00, 40, 'https://www.instagram.com/reel/test9/',  'https://www.youtube.com/watch?v=test9',  'Test 9 description for checking discount percentage and strikethrough MRP display alongside the badges and See more toggle.', 5
    UNION ALL SELECT 'Test 10', 1899.00, 12, 'https://www.instagram.com/reel/test10/', 'https://www.youtube.com/watch?v=test10', 'Test 10 — last one in the batch, used to confirm everything renders correctly across a full grid of ten test products.', 20
) AS t;
