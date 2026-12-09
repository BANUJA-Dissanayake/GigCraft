-- AI Freelance Database Schema & Seed Data
-- Select your database in phpMyAdmin first, then import this file.

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `messages`;
DROP TABLE IF EXISTS `disputes`;
DROP TABLE IF EXISTS `reviews`;
DROP TABLE IF EXISTS `payments`;
DROP TABLE IF EXISTS `contracts`;
DROP TABLE IF EXISTS `proposals`;
DROP TABLE IF EXISTS `projects`;
DROP TABLE IF EXISTS `services`;
DROP TABLE IF EXISTS `freelancer_skills`;
DROP TABLE IF EXISTS `freelancer_profiles`;
DROP TABLE IF EXISTS `skills`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `users`;

SET FOREIGN_KEY_CHECKS = 1;

-- 1. Users (Clients, Freelancers, Admins, Managers)
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(160) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('client', 'freelancer', 'admin', 'manager') NOT NULL DEFAULT 'client',
  `phone` VARCHAR(30) DEFAULT NULL,
  `country` VARCHAR(80) DEFAULT 'Global',
  `status` ENUM('active', 'suspended', 'pending') NOT NULL DEFAULT 'active',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_users_role` (`role`),
  INDEX `idx_users_status` (`status`)
) ENGINE=InnoDB;

-- 2. AI Categories
CREATE TABLE `categories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL UNIQUE,
  `slug` VARCHAR(120) NOT NULL UNIQUE,
  `description` VARCHAR(255) DEFAULT NULL,
  `icon` VARCHAR(60) DEFAULT 'bi-cpu',
  `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB;

-- 3. AI Skills
CREATE TABLE `skills` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(80) NOT NULL UNIQUE,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_skills_category` FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 4. Freelancer Profiles
CREATE TABLE `freelancer_profiles` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL UNIQUE,
  `headline` VARCHAR(160) NOT NULL,
  `bio` TEXT,
  `hourly_rate` DECIMAL(10,2) NOT NULL DEFAULT 35.00,
  `experience_years` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `portfolio_url` VARCHAR(255) DEFAULT NULL,
  `github_url` VARCHAR(255) DEFAULT NULL,
  `availability` ENUM('available', 'busy') NOT NULL DEFAULT 'available',
  `rating_avg` DECIMAL(3,2) NOT NULL DEFAULT 0.00,
  `total_reviews` INT UNSIGNED NOT NULL DEFAULT 0,
  `total_earned` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_fp_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 5. Freelancer Skills (Many-to-Many)
CREATE TABLE `freelancer_skills` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `freelancer_id` INT UNSIGNED NOT NULL,
  `skill_id` INT UNSIGNED NOT NULL,
  `proficiency` ENUM('Beginner', 'Intermediate', 'Expert') NOT NULL DEFAULT 'Intermediate',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_freelancer_skill` (`freelancer_id`, `skill_id`),
  CONSTRAINT `fk_fs_user` FOREIGN KEY (`freelancer_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_fs_skill` FOREIGN KEY (`skill_id`) REFERENCES `skills`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 6. AI Services / Gigs (Fiverr-style listings by Freelancers)
CREATE TABLE `services` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `freelancer_id` INT UNSIGNED NOT NULL,
  `category_id` INT UNSIGNED NOT NULL,
  `title` VARCHAR(180) NOT NULL,
  `description` TEXT NOT NULL,
  `price` DECIMAL(10,2) NOT NULL,
  `delivery_days` INT UNSIGNED NOT NULL DEFAULT 5,
  `tech_stack` VARCHAR(255) DEFAULT NULL,
  `image_url` VARCHAR(255) DEFAULT 'uploads/gigs/gig_rag_chatbot.png',
  `status` ENUM('active', 'paused') NOT NULL DEFAULT 'active',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_services_category` (`category_id`),
  CONSTRAINT `fk_srv_freelancer` FOREIGN KEY (`freelancer_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_srv_category` FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- 7. AI Projects (Upwork-style job posts by Clients)
CREATE TABLE `projects` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `client_id` INT UNSIGNED NOT NULL,
  `category_id` INT UNSIGNED NOT NULL,
  `title` VARCHAR(180) NOT NULL,
  `description` TEXT NOT NULL,
  `required_skills` VARCHAR(255) DEFAULT NULL,
  `budget_min` DECIMAL(10,2) NOT NULL,
  `budget_max` DECIMAL(10,2) NOT NULL,
  `deadline` DATE DEFAULT NULL,
  `status` ENUM('open', 'in_progress', 'completed', 'cancelled', 'disputed') NOT NULL DEFAULT 'open',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_projects_status` (`status`),
  INDEX `idx_projects_category` (`category_id`),
  CONSTRAINT `fk_proj_client` FOREIGN KEY (`client_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_proj_category` FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- 8. Proposals (Freelancers bid on Client Projects)
CREATE TABLE `proposals` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `project_id` INT UNSIGNED NOT NULL,
  `freelancer_id` INT UNSIGNED NOT NULL,
  `cover_letter` TEXT NOT NULL,
  `bid_amount` DECIMAL(10,2) NOT NULL,
  `delivery_days` INT UNSIGNED NOT NULL DEFAULT 7,
  `status` ENUM('pending', 'accepted', 'rejected', 'withdrawn') NOT NULL DEFAULT 'pending',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_project_freelancer` (`project_id`, `freelancer_id`),
  CONSTRAINT `fk_prop_project` FOREIGN KEY (`project_id`) REFERENCES `projects`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_prop_freelancer` FOREIGN KEY (`freelancer_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 9. Contracts / Orders (Active work agreements)
CREATE TABLE `contracts` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `project_id` INT UNSIGNED DEFAULT NULL,
  `service_id` INT UNSIGNED DEFAULT NULL,
  `proposal_id` INT UNSIGNED DEFAULT NULL,
  `client_id` INT UNSIGNED NOT NULL,
  `freelancer_id` INT UNSIGNED NOT NULL,
  `title` VARCHAR(180) NOT NULL,
  `agreed_amount` DECIMAL(10,2) NOT NULL,
  `deliverable_notes` TEXT DEFAULT NULL,
  `deliverable_link` VARCHAR(255) DEFAULT NULL,
  `status` ENUM('active', 'submitted', 'completed', 'disputed', 'cancelled') NOT NULL DEFAULT 'active',
  `started_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `submitted_at` DATETIME DEFAULT NULL,
  `completed_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  INDEX `idx_contracts_status` (`status`),
  CONSTRAINT `fk_con_project` FOREIGN KEY (`project_id`) REFERENCES `projects`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_con_service` FOREIGN KEY (`service_id`) REFERENCES `services`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_con_proposal` FOREIGN KEY (`proposal_id`) REFERENCES `proposals`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_con_client` FOREIGN KEY (`client_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_con_freelancer` FOREIGN KEY (`freelancer_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 10. Payments (Escrow, Release, Refund)
CREATE TABLE `payments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `contract_id` INT UNSIGNED NOT NULL,
  `client_id` INT UNSIGNED NOT NULL,
  `freelancer_id` INT UNSIGNED NOT NULL,
  `amount` DECIMAL(10,2) NOT NULL,
  `platform_fee` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `net_amount` DECIMAL(10,2) NOT NULL,
  `payment_method` ENUM('card', 'bank_transfer', 'paypal', 'wallet') NOT NULL DEFAULT 'card',
  `transaction_ref` VARCHAR(80) NOT NULL,
  `status` ENUM('escrow', 'released', 'refunded', 'failed') NOT NULL DEFAULT 'escrow',
  `paid_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `released_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  INDEX `idx_payments_status` (`status`),
  CONSTRAINT `fk_pay_contract` FOREIGN KEY (`contract_id`) REFERENCES `contracts`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pay_client` FOREIGN KEY (`client_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pay_freelancer` FOREIGN KEY (`freelancer_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 11. Reviews (Client reviews Freelancer after contract completion)
CREATE TABLE `reviews` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `contract_id` INT UNSIGNED NOT NULL UNIQUE,
  `client_id` INT UNSIGNED NOT NULL,
  `freelancer_id` INT UNSIGNED NOT NULL,
  `rating` TINYINT UNSIGNED NOT NULL,
  `comment` TEXT,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_rev_contract` FOREIGN KEY (`contract_id`) REFERENCES `contracts`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rev_client` FOREIGN KEY (`client_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rev_freelancer` FOREIGN KEY (`freelancer_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 12. Disputes (Managed & resolved by Admins)
CREATE TABLE `disputes` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `contract_id` INT UNSIGNED NOT NULL,
  `raised_by` INT UNSIGNED NOT NULL,
  `reason` VARCHAR(160) NOT NULL,
  `description` TEXT NOT NULL,
  `status` ENUM('open', 'under_review', 'resolved_client', 'resolved_freelancer', 'closed') NOT NULL DEFAULT 'open',
  `admin_note` TEXT DEFAULT NULL,
  `resolved_by` INT UNSIGNED DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `resolved_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  INDEX `idx_disputes_status` (`status`),
  CONSTRAINT `fk_disp_contract` FOREIGN KEY (`contract_id`) REFERENCES `contracts`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_disp_user` FOREIGN KEY (`raised_by`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_disp_admin` FOREIGN KEY (`resolved_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 13. Contract Messages (Simple communication log)
CREATE TABLE `messages` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `contract_id` INT UNSIGNED NOT NULL,
  `sender_id` INT UNSIGNED NOT NULL,
  `message` TEXT NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_msg_contract` FOREIGN KEY (`contract_id`) REFERENCES `contracts`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_msg_sender` FOREIGN KEY (`sender_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================================
-- SEED DATA (Demo password for all accounts: 123456)
-- ============================================================================

INSERT INTO `users` (`id`, `full_name`, `email`, `password`, `role`, `phone`, `country`, `status`, `created_at`) VALUES
(1, 'Maya Perera', 'client@aifreelance.com', '$2y$10$CP/tEJndXr2Jajzqz90RKuDBGNbDiIBG/edjDM7pWZcCubfvaEPpi', 'client', '+94 77 111 2233', 'Sri Lanka', 'active', '2026-07-10 09:00:00'),
(2, 'Liam Chen', 'client2@aifreelance.com', '$2y$10$CP/tEJndXr2Jajzqz90RKuDBGNbDiIBG/edjDM7pWZcCubfvaEPpi', 'client', '+1 415 555 0144', 'USA', 'active', '2026-08-14 11:20:00'),
(3, 'Kavindu Silva', 'freelancer@aifreelance.com', '$2y$10$CP/tEJndXr2Jajzqz90RKuDBGNbDiIBG/edjDM7pWZcCubfvaEPpi', 'freelancer', '+94 71 222 3344', 'Sri Lanka', 'active', '2026-07-12 10:15:00'),
(4, 'Sofia Rossi', 'sofia@aifreelance.com', '$2y$10$CP/tEJndXr2Jajzqz90RKuDBGNbDiIBG/edjDM7pWZcCubfvaEPpi', 'freelancer', '+44 7700 900123', 'UK', 'active', '2026-08-01 14:30:00'),
(5, 'Arjun Mehta', 'arjun@aifreelance.com', '$2y$10$CP/tEJndXr2Jajzqz90RKuDBGNbDiIBG/edjDM7pWZcCubfvaEPpi', 'freelancer', '+91 98200 11223', 'India', 'active', '2026-09-05 16:45:00'),
(6, 'Platform Admin', 'admin@aifreelance.com', '$2y$10$CP/tEJndXr2Jajzqz90RKuDBGNbDiIBG/edjDM7pWZcCubfvaEPpi', 'admin', '+94 11 234 5678', 'Sri Lanka', 'active', '2026-07-01 08:00:00'),
(7, 'Analytics Manager', 'manager@aifreelance.com', '$2y$10$CP/tEJndXr2Jajzqz90RKuDBGNbDiIBG/edjDM7pWZcCubfvaEPpi', 'manager', '+94 11 987 6543', 'Sri Lanka', 'active', '2026-07-01 08:00:00');

INSERT INTO `categories` (`id`, `name`, `slug`, `description`, `icon`, `status`) VALUES
(1, 'Machine Learning', 'machine-learning', 'Predictive modeling, tabular ML, recommendation engines & forecasting.', 'bi-cpu', 'active'),
(2, 'Natural Language Processing', 'nlp', 'Chatbots, sentiment analysis, NER, document parsing & text classification.', 'bi-chat-square-text', 'active'),
(3, 'Computer Vision', 'computer-vision', 'Object detection, OCR, facial recognition, segmentation & video analytics.', 'bi-eye', 'active'),
(4, 'Generative AI & LLMs', 'generative-ai', 'RAG pipelines, LLM fine-tuning, AI agents, prompt engineering & diffusion.', 'bi-stars', 'active'),
(5, 'Data Science & Analytics', 'data-science', 'ETL pipelines, feature engineering, BI dashboards & statistical modeling.', 'bi-bar-chart-line', 'active'),
(6, 'MLOps & Deployment', 'mlops', 'Dockerized model APIs, FastAPI serving, GPU scaling & CI/CD for AI.', 'bi-hdd-network', 'active');

INSERT INTO `skills` (`id`, `category_id`, `name`) VALUES
(1, 1, 'Python'),
(2, 1, 'Scikit-learn'),
(3, 1, 'XGBoost'),
(4, 1, 'PyTorch'),
(5, 2, 'HuggingFace'),
(6, 2, 'spaCy'),
(7, 3, 'OpenCV'),
(8, 3, 'YOLOv8'),
(9, 4, 'LangChain'),
(10, 4, 'RAG Systems'),
(11, 4, 'LLM Fine-Tuning'),
(12, 5, 'Pandas & SQL'),
(13, 6, 'FastAPI & Docker');

INSERT INTO `freelancer_profiles` (`user_id`, `headline`, `bio`, `hourly_rate`, `experience_years`, `portfolio_url`, `github_url`, `availability`, `rating_avg`, `total_reviews`, `total_earned`) VALUES
(3, 'Senior Generative AI & RAG Engineer', 'Building production LLM agents, vector search pipelines, and custom fine-tuned models for startups and enterprise teams.', 55.00, 5, 'https://kavindu-ai.dev', 'https://github.com/kavindu-ai', 'available', 4.90, 2, 2450.00),
(4, 'Computer Vision & Deep Learning Specialist', 'Specialized in real-time YOLOv8 object detection, OCR document extraction, and edge deployment with PyTorch & OpenCV.', 65.00, 6, 'https://sofiarossi.ai', 'https://github.com/sofiarossi-cv', 'available', 4.80, 1, 1800.00),
(5, 'Applied ML & MLOps Architect', 'End-to-end tabular ML, churn prediction, demand forecasting, and scalable FastAPI/Docker deployments.', 48.00, 4, 'https://arjunml.io', 'https://github.com/arjun-mlops', 'available', 5.00, 1, 950.00);

INSERT INTO `freelancer_skills` (`freelancer_id`, `skill_id`, `proficiency`) VALUES
(3, 1, 'Expert'), (3, 5, 'Expert'), (3, 9, 'Expert'), (3, 10, 'Expert'), (3, 11, 'Intermediate'),
(4, 1, 'Expert'), (4, 4, 'Expert'), (4, 7, 'Expert'), (4, 8, 'Expert'),
(5, 1, 'Expert'), (5, 2, 'Expert'), (5, 3, 'Expert'), (5, 12, 'Expert'), (5, 13, 'Expert');

INSERT INTO `services` (`id`, `freelancer_id`, `category_id`, `title`, `description`, `price`, `delivery_days`, `tech_stack`, `image_url`, `status`, `created_at`) VALUES
(1, 3, 4, 'I will build a custom RAG chatbot for your PDFs and docs', 'Production RAG chatbot with source citations, vector database setup, and clean web chat widget.', 450.00, 5, 'Python, LangChain, ChromaDB, FastAPI', 'uploads/gigs/gig_rag_chatbot.png', 'active', '2026-09-10 10:00:00'),
(2, 4, 3, 'I will train a real-time YOLOv8 object detection model', 'Train and optimize a custom YOLOv8 vision pipeline on your dataset with exported ONNX/PyTorch weights.', 600.00, 7, 'PyTorch, YOLOv8, OpenCV, ONNX', 'uploads/gigs/gig_yolo_vision.png', 'active', '2026-09-15 12:30:00'),
(3, 5, 1, 'I will build a customer churn and revenue forecast ML model', 'Feature engineering, XGBoost benchmarking, SHAP explainability report, and prediction API.', 380.00, 4, 'Python, XGBoost, Scikit-learn, FastAPI', 'uploads/gigs/gig_ml_forecast.png', 'active', '2026-10-02 09:45:00'),
(4, 3, 2, 'I will extract structured invoice data using NLP models', 'Extract structured JSON fields from unstructured PDFs and emails using transformer NER models.', 520.00, 6, 'HuggingFace, spaCy, PyMuPDF, FastAPI', 'uploads/gigs/gig_nlp_extractor.png', 'active', '2026-10-18 15:20:00'),
(5, 3, 4, 'I will fine-tune Llama or Mistral LLM on your custom dataset', 'QLoRA fine-tuning with PEFT, benchmark evaluation metrics, and ready-to-serve model weights.', 750.00, 7, 'PyTorch, HuggingFace, PEFT, LoRA', 'uploads/gigs/gig_llm_finetune.png', 'active', '2026-10-25 11:10:00'),
(6, 5, 6, 'I will deploy your AI model with FastAPI, Docker and GPU scaling', 'Containerized REST API with Swagger docs, request batching, health checks, and deployment guide.', 420.00, 4, 'FastAPI, Docker, Redis, Python', 'uploads/gigs/gig_mlops_api.png', 'active', '2026-11-02 14:00:00'),
(7, 4, 3, 'I will build an OCR document scanner and table parser in Python', 'Extract text, tables, and form fields from scanned PDFs and receipts into clean CSV/JSON.', 340.00, 4, 'OpenCV, PaddleOCR, Python, FastAPI', 'uploads/gigs/gig_ocr_scanner.png', 'active', '2026-11-08 09:15:00'),
(8, 3, 2, 'I will create a multi-language sentiment analysis and ticket router', 'Classify customer emails and support tickets by urgency and sentiment with REST endpoints.', 290.00, 3, 'Transformers, BERT, Python, FastAPI', 'uploads/gigs/gig_sentiment_bot.png', 'active', '2026-11-12 13:40:00'),
(9, 5, 5, 'I will clean your data and build a predictive Python BI dashboard', 'Data cleaning pipeline, feature analysis, and interactive forecasting charts for business KPIs.', 310.00, 4, 'Pandas, SQL, Plotly, Scikit-learn', 'uploads/gigs/gig_bi_analytics.png', 'active', '2026-11-18 10:20:00'),
(10, 4, 1, 'I will build an e-commerce product recommendation engine', 'Personalized item-to-item and user recommendations using embeddings and Faiss similarity search.', 490.00, 6, 'PyTorch, Embeddings, Faiss, Python', 'uploads/gigs/gig_recommender.png', 'active', '2026-11-24 16:05:00');

INSERT INTO `projects` (`id`, `client_id`, `category_id`, `title`, `description`, `required_skills`, `budget_min`, `budget_max`, `deadline`, `status`, `created_at`) VALUES
(1, 1, 4, 'Build Internal HR Policy RAG Assistant', 'Need an AI assistant that answers employee HR policy questions accurately from 120 internal PDFs with source citations.', 'LangChain, RAG Systems, Python', 600.00, 1100.00, '2026-12-28', 'completed', '2026-08-05 10:00:00'),
(2, 2, 3, 'Warehouse Defect Detection via CCTV Frames', 'Looking for a computer vision engineer to detect damaged packages on conveyor belts in real time.', 'YOLOv8, OpenCV, PyTorch', 1200.00, 2000.00, '2026-12-30', 'completed', '2026-09-12 11:30:00'),
(3, 1, 1, 'E-Commerce Demand Forecasting Pipeline', 'Predict weekly SKU demand across 400 products using historical orders, promotions, and seasonality.', 'XGBoost, Scikit-learn, Pandas', 700.00, 1000.00, '2027-01-10', 'completed', '2026-10-05 14:15:00'),
(4, 2, 2, 'Multilingual Support Ticket Sentiment & Routing', 'Classify incoming support tickets into urgency tiers and sentiment across English and Spanish.', 'HuggingFace, spaCy, Python', 500.00, 900.00, '2027-01-15', 'in_progress', '2026-11-08 09:40:00'),
(5, 1, 4, 'Fine-Tune Open-Source LLM for Legal Summarization', 'Fine-tune Llama/Mistral with LoRA on 5,000 anonymized case briefs and evaluate ROUGE scores.', 'LLM Fine-Tuning, PyTorch, HuggingFace', 900.00, 1600.00, '2027-01-25', 'open', '2026-11-25 16:00:00'),
(6, 2, 6, 'Containerize & Autoscale Image Generation API', 'Deploy our Stable Diffusion / Flux workflow behind FastAPI, Redis queue, and GPU autoscaling.', 'FastAPI & Docker, Python, PyTorch', 650.00, 1200.00, '2027-02-01', 'open', '2026-12-01 13:10:00');

INSERT INTO `proposals` (`id`, `project_id`, `freelancer_id`, `cover_letter`, `bid_amount`, `delivery_days`, `status`, `created_at`) VALUES
(1, 1, 3, 'I have delivered 10+ enterprise RAG bots with hybrid BM25 + dense retrieval and citation verification.', 950.00, 7, 'accepted', '2026-08-06 11:00:00'),
(2, 2, 4, 'I can train a custom YOLOv8s detector on your labeled conveyor images and hit >94% mAP at 30 FPS.', 1800.00, 10, 'accepted', '2026-09-13 09:20:00'),
(3, 3, 5, 'I will build a cross-validated XGBoost forecasting pipeline with backtesting and weekly retraining.', 950.00, 6, 'accepted', '2026-10-06 10:00:00'),
(4, 4, 3, 'I can fine-tune XLM-RoBERTa for multilingual ticket routing and deploy a fast REST endpoint.', 780.00, 6, 'accepted', '2026-11-09 12:00:00'),
(5, 5, 3, 'I have extensive QLoRA fine-tuning experience using PEFT and HuggingFace TRL with automated evals.', 1350.00, 9, 'pending', '2026-11-26 10:30:00'),
(6, 5, 4, 'Happy to help benchmark LoRA adapters and build a clean evaluation suite for legal briefs.', 1420.00, 10, 'pending', '2026-11-27 14:15:00'),
(7, 6, 5, 'I specialize in Dockerized GPU inference APIs using FastAPI, Celery/Redis queues, and health checks.', 980.00, 5, 'pending', '2026-12-02 11:05:00');

INSERT INTO `contracts` (`id`, `project_id`, `service_id`, `proposal_id`, `client_id`, `freelancer_id`, `title`, `agreed_amount`, `deliverable_notes`, `deliverable_link`, `status`, `started_at`, `submitted_at`, `completed_at`) VALUES
(1, 1, NULL, 1, 1, 3, 'Build Internal HR Policy RAG Assistant', 950.00, 'Delivered FastAPI + ChromaDB RAG app with PDF ingestion script and citation UI.', 'https://github.com/demo/hr-rag-assistant', 'completed', '2026-08-07 09:00:00', '2026-08-14 17:00:00', '2026-08-15 10:00:00'),
(2, 2, NULL, 2, 2, 4, 'Warehouse Defect Detection via CCTV Frames', 1800.00, 'Delivered YOLOv8 ONNX weights, evaluation metrics (95.2% mAP), and live RTSP demo.', 'https://github.com/demo/warehouse-cv', 'completed', '2026-09-14 10:00:00', '2026-09-24 16:30:00', '2026-09-25 11:00:00'),
(3, 3, NULL, 3, 1, 5, 'E-Commerce Demand Forecasting Pipeline', 950.00, 'Delivered forecasting notebook, XGBoost model artifact, and CSV batch predictor.', 'https://github.com/demo/sku-forecast', 'completed', '2026-10-07 09:30:00', '2026-10-13 15:00:00', '2026-10-14 12:00:00'),
(4, NULL, 1, NULL, 2, 3, 'Custom RAG AI Chatbot for Your Docs & PDFs', 450.00, 'Delivered initial chatbot build; client requested extra Slack integration.', 'https://github.com/demo/docs-rag-bot', 'disputed', '2026-11-01 10:00:00', '2026-11-06 14:00:00', NULL),
(5, 4, NULL, 4, 2, 3, 'Multilingual Support Ticket Sentiment & Routing', 780.00, NULL, NULL, 'active', '2026-11-10 11:00:00', NULL, NULL),
(6, NULL, 1, NULL, 1, 3, 'Custom RAG AI Chatbot (Sales Playbook)', 1500.00, 'Completed and verified by client.', 'https://github.com/demo/sales-rag', 'completed', '2026-11-15 09:00:00', '2026-11-20 18:00:00', '2026-11-21 10:00:00');

INSERT INTO `payments` (`id`, `contract_id`, `client_id`, `freelancer_id`, `amount`, `platform_fee`, `net_amount`, `payment_method`, `transaction_ref`, `status`, `paid_at`, `released_at`) VALUES
(1, 1, 1, 3, 950.00, 95.00, 855.00, 'card', 'TXN-20260807-001', 'released', '2026-08-07 09:10:00', '2026-08-15 10:05:00'),
(2, 2, 2, 4, 1800.00, 180.00, 1620.00, 'bank_transfer', 'TXN-20260914-002', 'released', '2026-09-14 10:15:00', '2026-09-25 11:05:00'),
(3, 3, 1, 5, 950.00, 95.00, 855.00, 'paypal', 'TXN-20261007-003', 'released', '2026-10-07 09:45:00', '2026-10-14 12:10:00'),
(4, 4, 2, 3, 450.00, 45.00, 405.00, 'card', 'TXN-20261101-004', 'escrow', '2026-11-01 10:05:00', NULL),
(5, 5, 2, 3, 780.00, 78.00, 702.00, 'card', 'TXN-20261110-005', 'escrow', '2026-11-10 11:10:00', NULL),
(6, 6, 1, 3, 1500.00, 150.00, 1350.00, 'card', 'TXN-20261115-006', 'released', '2026-11-15 09:15:00', '2026-11-21 10:05:00');

INSERT INTO `reviews` (`id`, `contract_id`, `client_id`, `freelancer_id`, `rating`, `comment`, `created_at`) VALUES
(1, 1, 1, 3, 5, 'Outstanding RAG accuracy and super clean FastAPI code. Citations worked on every policy document!', '2026-08-15 10:30:00'),
(2, 2, 2, 4, 5, 'Sofia hit our accuracy target ahead of schedule and helped optimize inference latency.', '2026-09-25 12:00:00'),
(3, 3, 1, 5, 5, 'Clear backtesting methodology and reduced our SKU forecast error by 18%.', '2026-10-14 13:00:00'),
(4, 6, 1, 3, 5, 'Second project with Kavindu, very reliable and delivered on time.', '2026-11-21 11:00:00');

INSERT INTO `disputes` (`id`, `contract_id`, `raised_by`, `reason`, `description`, `status`, `admin_note`, `resolved_by`, `created_at`, `resolved_at`) VALUES
(1, 4, 2, 'Scope Clarification on Slack Bot', 'Service listing focused on web widget, client expected Slack bot deployment included in base price.', 'open', NULL, NULL, '2026-11-07 09:30:00', NULL);

INSERT INTO `messages` (`contract_id`, `sender_id`, `message`, `created_at`) VALUES
(5, 2, 'Hi Kavindu, I have uploaded the anonymized support ticket CSV sample.', '2026-11-10 11:30:00'),
(5, 3, 'Thanks Liam! Training the multilingual XLM-RoBERTa baseline today.', '2026-11-10 13:15:00');
