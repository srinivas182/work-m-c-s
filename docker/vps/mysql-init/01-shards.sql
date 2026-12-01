-- WURK test server: the two shared tenant databases (shards) next to the central one. Runs once, on an empty MySQL.
CREATE DATABASE IF NOT EXISTS wurk_shard_1 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE IF NOT EXISTS wurk_shard_2 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL PRIVILEGES ON wurk_shard_1.* TO 'wurk'@'%';
GRANT ALL PRIVILEGES ON wurk_shard_2.* TO 'wurk'@'%';
FLUSH PRIVILEGES;
