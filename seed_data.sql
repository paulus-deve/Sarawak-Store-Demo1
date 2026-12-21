USE sarawak_crafts_db;

-- Sample Users (Replace password_hash values in app code with real bcrypt/Argon2 hashes)
INSERT INTO users (
    full_name, email, password_hash, contact_number,
    delivery_address, postcode, city, state, role, is_active
) VALUES
(
    'Dayang Nurul Aisyah',
    'admin@sarawakcrafts.my',
    '$2y$10$examplehashedpasswordforadminaccount0000000000000000000',
    '0128891122',
    'No. 8, Lorong Kuching Heritage, 93000 Kuching',
    '93000',
    'Kuching',
    'Sarawak',
    'admin',
    1
),
(
    'Siti Aminah binti Ali',
    'aminah@example.com',
    '$2y$10$examplehashedpasswordformemberone00000000000000000000',
    '0128765432',
    'Lot 12, Jalan Muara Tuang, 94300 Kota Samarahan',
    '94300',
    'Kota Samarahan',
    'Sarawak',
    'member',
    1
),
(
    'Roderick Anak Nyawai',
    'roderick.n@example.com',
    '$2y$10$examplehashedpasswordformembertwo00000000000000000000',
    '0198452210',
    'Sublot 45, Jalan Brooke, 96000 Sibu',
    '96000',
    'Sibu',
    'Sarawak',
    'member',
    1
);

-- 5 Product Categories (Requirement: at least 4 categories)
INSERT INTO categories (name, slug, description, is_active) VALUES
(
    'Pua Kumbu & Textiles',
    'pua-kumbu-textiles',
    'Handwoven ceremonial cloths, table runners, and traditional textiles inspired by Iban and Sarawak heritage motifs.',
    1
),
(
    'Beadwork & Jewellery',
    'beadwork-jewellery',
    'Intricate Orang Ulu and Sarawak beadwork necklaces, bracelets, earrings, and traditional accessories.',
    1
),
(
    'Woven Baskets & Rattan',
    'woven-baskets-rattan',
    'Handcrafted rattan, bamboo, and bemban baskets, mats, and everyday storage pieces made by local weavers.',
    1
),
(
    'Wood Carvings & Pottery',
    'wood-carvings-pottery',
    'Hand-carved belian and hardwood sculptures, masks, and traditional Sarawak stoneware and pottery.',
    1
),
(
    'Heritage Souvenirs & Keepsakes',
    'heritage-souvenirs-keepsakes',
    'Compact cultural keepsakes, bookmarks, keychains, and gift items celebrating Sarawak traditions.',
    1
);

-- 22 Sarawak Craft Products (Requirement: at least 20 products)
INSERT INTO products (
    category_id, name, slug, description, price, stock, image_path, is_available
) VALUES
-- Category 1: Pua Kumbu & Textiles (4 items)
(
    1,
    'Pua Kumbu Table Runner',
    'pua-kumbu-table-runner',
    'Handwoven cotton table runner featuring traditional Sarawak geometric motifs in deep crimson and indigo tones.',
    189.90,
    18,
    'pua-kumbu-01.webp',
    1
),
(
    1,
    'Engkeramba Ceremonial Pua Kumbu Throw',
    'engkeramba-ceremonial-pua-kumbu-throw',
    'Detailed heritage textile piece woven with natural dye-inspired patterns suitable for wall display or throws.',
    420.00,
    7,
    'pua-kumbu-02.webp',
    1
),
(
    1,
    'Sarawak Motif Woven Cushion Cover',
    'sarawak-motif-woven-cushion-cover',
    'Textured cushion cover crafted from traditional Sarawak woven fabric with concealed zipper closure.',
    58.00,
    35,
    'pua-kumbu-03.webp',
    1
),
(
    1,
    'Kain Tenunan Sarawak Scarf',
    'kain-tenunan-sarawak-scarf',
    'Lightweight handwoven shawl showcasing subtle ethnic borders for formal wear or travel keepsakes.',
    95.00,
    22,
    'pua-kumbu-04.webp',
    1
),

-- Category 2: Beadwork & Jewellery (4 items)
(
    2,
    'Orang Ulu Beaded Choker Necklace',
    'orang-ulu-beaded-choker-necklace',
    'Hand-strung glass bead choker featuring classic Sarawak diamond and floral motifs with secure clasp.',
    75.00,
    25,
    'beadwork-01.webp',
    1
),
(
    2,
    'Kenyah Multi-Strand Bead Bracelet',
    'kenyah-multi-strand-bead-bracelet',
    'Colorful handcrafted bead bracelet made by local artisans using vibrant seed beads and traditional patterns.',
    34.50,
    48,
    'beadwork-02.webp',
    1
),
(
    2,
    'Borneo Heritage Beaded Earrings',
    'borneo-heritage-beaded-earrings',
    'Lightweight dangle earrings crafted with intricate beadwork inspired by traditional Sarawak adornment.',
    28.00,
    40,
    'beadwork-03.webp',
    1
),
(
    2,
    'Royal Hornbill Beaded Pendant Set',
    'royal-hornbill-beaded-pendant-set',
    'Statement beaded pendant paired with matching stud earrings celebrating Sarawak cultural symbolism.',
    89.00,
    12,
    'beadwork-04.webp',
    1
),

-- Category 3: Woven Baskets & Rattan (5 items)
(
    3,
    'Penan Handwoven Rattan Market Basket',
    'penan-handwoven-rattan-market-basket',
    'Sturdy open-weave rattan basket ideal for market trips, picnics, or warm home storage solutions.',
    68.00,
    30,
    'woven-01.webp',
    1
),
(
    3,
    'Bemban Covered Storage Box Set',
    'bemban-covered-storage-box-set',
    'Set of two tightly woven bemban baskets with fitted lids for organizing crafts, linens, or accessories.',
    112.00,
    14,
    'woven-02.webp',
    1
),
(
    3,
    'Sarawak Rattan Serving Tray',
    'sarawak-rattan-serving-tray',
    'Circular hand-plaited rattan tray with braided rim designed for serving tea, snacks, or table decor.',
    49.90,
    27,
    'woven-03.webp',
    1
),
(
    3,
    'Woven Pandan Picnic Mat',
    'woven-pandan-picnic-mat',
    'Foldable mat woven from dried leaves with patterned trim, easy to roll up and carry anywhere.',
    54.00,
    20,
    'woven-04.webp',
    1
),
(
    3,
    'Miniature Woven Rattan Backpack',
    'miniature-woven-rattan-backpack',
    'Compact decorative and light-carry woven backpack blending traditional basketry with modern form.',
    84.00,
    9,
    'woven-05.webp',
    1
),

-- Category 4: Wood Carvings & Pottery (5 items)
(
    4,
    'Hand-Carved Hornbill Wood Sculpture',
    'hand-carved-hornbill-wood-sculpture',
    'Detailed wooden carving of Sarawak iconic hornbill finished with smooth natural wood polish.',
    165.00,
    11,
    'carving-01.webp',
    1
),
(
    4,
    'Traditional Sarawak Wooden Mask',
    'traditional-sarawak-wooden-mask',
    'Hand-chiseled decorative wall mask featuring expressive carved relief and earthy natural tones.',
    135.00,
    8,
    'carving-02.webp',
    1
),
(
    4,
    'Sarawak Glazed Ceramic Tea Jar',
    'sarawak-glazed-ceramic-tea-jar',
    'Wheel-thrown ceramic canister with snug lid and glaze finish suited for dry tea leaves or pantry goods.',
    64.00,
    24,
    'pottery-01.webp',
    1
),
(
    4,
    'Terracotta Heritage Planter Pot',
    'terracotta-heritage-planter-pot',
    'Hand-formed clay planter with subtle incised bands for indoor plants, succulents, or herbs.',
    42.00,
    32,
    'pottery-02.webp',
    1
),
(
    4,
    'Carved Hardwood Desk Pen Holder',
    'carved-hardwood-desk-pen-holder',
    'Solid wood desk organizer carved with traditional border motifs for stationery and daily essentials.',
    38.00,
    29,
    'carving-03.webp',
    1
),

-- Category 5: Heritage Souvenirs & Keepsakes (4 items)
(
    5,
    'Pua Motif Woven Bookmark Set',
    'pua-motif-woven-bookmark-set',
    'Pack of three woven fabric bookmarks with tassels featuring classic Sarawak textile patterns.',
    18.00,
    75,
    'souvenir-01.webp',
    1
),
(
    5,
    'Sarawak Beaded Keychain Charm',
    'sarawak-beaded-keychain-charm',
    'Small handcrafted beaded keyring make an easy travel souvenir for friends, family, or colleagues.',
    15.50,
    90,
    'souvenir-02.webp',
    1
),
(
    5,
    'Mini Wooden Perisai Shield Magnet',
    'mini-wooden-perisai-shield-magnet',
    'Miniature carved shield fridge magnet inspired by traditional Sarawak warrior motifs.',
    14.00,
    65,
    'souvenir-03.webp',
    1
),
(
    5,
    'Sarawak Heritage Coaster Quartette',
    'sarawak-heritage-coaster-quartette',
    'Set of four cork-backed coasters decorated with cultural motifs from across Sarawak communities.',
    26.00,
    50,
    'souvenir-04.webp',
    1
);

-- Tags & Many-to-Many Mapping
INSERT INTO product_tags (name, slug) VALUES
('Handmade', 'handmade'),
('Gift Ready', 'gift-ready'),
('Heritage Motif', 'heritage-motif'),
('Eco Friendly', 'eco-friendly'),
('Home Decor', 'home-decor');

INSERT INTO product_tag_map (product_id, tag_id) VALUES
(1, 1), (1, 3), (1, 5),
(2, 1), (2, 3),
(5, 1), (5, 2), (5, 3),
(9, 1), (9, 4),
(14, 1), (14, 2), (14, 5),
(19, 2), (19, 3),
(20, 1), (20, 2);

-- Sample Completed Order, Payment & Audit Log (for testing order history & analytics)
INSERT INTO orders (
    order_number, user_id, status, subtotal_amount, shipping_fee, total_amount,
    shipping_address, shipping_postcode, shipping_city, shipping_state
) VALUES (
    'SWK-2026-0001',
    2,
    'Completed',
    247.90,
    10.00,
    257.90,
    'Lot 12, Jalan Muara Tuang, 94300 Kota Samarahan',
    '94300',
    'Kota Samarahan',
    'Sarawak'
);

INSERT INTO order_items (
    order_id, product_id, product_name_snapshot, unit_price, quantity, line_total
) VALUES
(1, 1, 'Pua Kumbu Table Runner', 189.90, 1, 189.90),
(1, 3, 'Sarawak Motif Woven Cushion Cover', 58.00, 1, 58.00);

INSERT INTO payments (
    order_id, payment_method, transaction_ref, amount_paid, payment_status, receipt_emailed, paid_at
) VALUES (
    1,
    'Dummy Bank / E-Wallet',
    'TXN-SWK-900001',
    257.90,
    'Paid',
    1,
    NOW()
);

INSERT INTO admin_audit_logs (
    admin_user_id, action_type, target_table, target_id, old_value, new_value, details
) VALUES (
    1,
    'ORDER_STATUS_CHANGE',
    'orders',
    '1',
    'Processing',
    'Completed',
    'Initial seeded order marked as Completed for analytics verification'
);