USE carwash_inventory;

INSERT INTO users (full_name, username, password, role, email, status)
VALUES (
    'System Administrator',
    'admin',
    '$2y$10$Wz9qXW1cPUJkha8RZ4GTMOTmZKZPGrUWTOWliiliqG4562NximAtS',
    'Admin',
    'admin@example.local',
    'Active'
);
