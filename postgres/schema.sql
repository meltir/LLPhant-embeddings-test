CREATE EXTENSION IF NOT EXISTS vector;

CREATE TABLE IF NOT EXISTS chunks (
    id SERIAL PRIMARY KEY,
    novel_title VARCHAR(255) NOT NULL,
    content TEXT NOT NULL,
    embedding vector(768),
    chunk_index INTEGER NOT NULL,
    source_type TEXT DEFAULT 'file'
);

CREATE TABLE IF NOT EXISTS housing_chunks (
    id SERIAL PRIMARY KEY,
    url VARCHAR(512) NOT NULL DEFAULT '',
    title VARCHAR(255) NOT NULL DEFAULT '',
    description TEXT NOT NULL,
    chunk_index INTEGER NOT NULL,
    embedding vector(768),
    source_type VARCHAR(255) NOT NULL DEFAULT 'housing',
    source_name VARCHAR(255) NOT NULL DEFAULT ''
);
