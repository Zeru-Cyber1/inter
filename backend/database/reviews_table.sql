USE interconnect_db;

CREATE TABLE IF NOT EXISTS reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    reviewer_id INT NOT NULL,
    supplier_id INT NOT NULL,
    rating TINYINT NOT NULL,
    review_text TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_review_order_reviewer (order_id, reviewer_id),
    INDEX idx_reviews_product (product_id),
    INDEX idx_reviews_reviewer (reviewer_id),
    INDEX idx_reviews_supplier (supplier_id),
    INDEX idx_reviews_rating (rating)
);
