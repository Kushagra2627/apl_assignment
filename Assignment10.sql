-- ============================================================
--  Assignment 10 – Conference Website Database
--  Database : conf_db
-- ============================================================

CREATE DATABASE IF NOT EXISTS conf_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE conf_db;

-- ─────────────────────────────────────────────────────────────
--  Users Table
-- ─────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS users (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    first_name    VARCHAR(60)  NOT NULL,
    last_name     VARCHAR(60)  NOT NULL,
    email         VARCHAR(150) NOT NULL UNIQUE,
    password      VARCHAR(255) NOT NULL,
    contact       VARCHAR(15)  NOT NULL,
    gender        ENUM('Male','Female','Other') NOT NULL,
    education     VARCHAR(100) NOT NULL,
    role          ENUM('Student','Faculty') NOT NULL,
    state         VARCHAR(80)  NOT NULL,
    city          VARCHAR(80)  NOT NULL,
    created_at    TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ─────────────────────────────────────────────────────────────
--  Conference Speakers / Committee Table (content section)
-- ─────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS speakers (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(120) NOT NULL,
    affiliation VARCHAR(200) NOT NULL,
    topic       VARCHAR(300) NOT NULL,
    photo_url   VARCHAR(300) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ─────────────────────────────────────────────────────────────
--  Important Dates Table (content section)
-- ─────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS important_dates (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    event_label VARCHAR(200) NOT NULL,
    event_date  DATE         NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ─────────────────────────────────────────────────────────────
--  Tracks / Topics Table (content section)
-- ─────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS tracks (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    track_name  VARCHAR(150) NOT NULL,
    description TEXT         NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ─────────────────────────────────────────────────────────────
--  Seed Data
-- ─────────────────────────────────────────────────────────────

-- Speakers
INSERT INTO speakers (name, affiliation, topic) VALUES
('Dr. Anjali Sharma',    'IIT Bombay',                        'Generative AI in Healthcare'),
('Prof. Rajiv Menon',    'NIT Trichy',                        'Large Language Models & Society'),
('Dr. Priya Nair',       'IISC Bangalore',                    'Responsible AI Frameworks'),
('Prof. Suresh Kumar',   'Anna University',                   'AI for Sustainable Development'),
('Dr. Meena Iyer',       'University of Hyderabad',           'Federated Learning at Scale'),
('Prof. Arjun Verma',    'BITS Pilani',                       'Explainable AI in Fintech');

-- Important Dates
INSERT INTO important_dates (event_label, event_date) VALUES
('Paper Submission Deadline',   '2026-06-30'),
('Notification of Acceptance',  '2026-08-15'),
('Camera-Ready Paper Due',      '2026-09-01'),
('Early Bird Registration',     '2026-09-15'),
('Conference Start Date',       '2026-11-10'),
('Conference End Date',         '2026-11-12');

-- Tracks
INSERT INTO tracks (track_name, description) VALUES
('Artificial Intelligence',     'Machine learning, deep learning, neural networks, reinforcement learning and related AI topics.'),
('Natural Language Processing', 'Text mining, sentiment analysis, machine translation, speech recognition and conversational AI.'),
('Computer Vision',             'Image classification, object detection, video processing and visual understanding systems.'),
('Data Science & Analytics',    'Big data, data engineering, statistical modelling and predictive analytics.'),
('AI in Healthcare',            'Medical imaging, disease prediction, drug discovery and clinical decision support.'),
('Ethical & Responsible AI',    'Fairness, accountability, transparency, bias mitigation and AI governance.');
