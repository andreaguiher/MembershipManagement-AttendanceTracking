CREATE TABLE HOME_SCREEN_OPTION (
    audience VARCHAR(20) NOT NULL,
    option_key VARCHAR(32) NOT NULL,
    is_enabled TINYINT(1) NOT NULL,
    PRIMARY KEY (audience, option_key)
);

INSERT INTO HOME_SCREEN_OPTION (audience, option_key, is_enabled) VALUES
    ('light_user', 'members', 1),
    ('light_user', 'families', 0),
    ('light_user', 'services', 1),
    ('light_user', 'dashboard', 0),
    ('light_user', 'users', 0),
    ('light_user', 'settings', 0),
    ('power_user', 'members', 1),
    ('power_user', 'families', 1),
    ('power_user', 'services', 1),
    ('power_user', 'dashboard', 1),
    ('power_user', 'users', 1),
    ('power_user', 'settings', 1);
