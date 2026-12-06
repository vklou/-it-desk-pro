USE it_desk_pro;

CREATE TABLE IF NOT EXISTS ticket_history (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ticket_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  action ENUM('status','assign') NOT NULL,
  old_status VARCHAR(20) NULL,
  new_status VARCHAR(20) NULL,
  old_assignee INT UNSIGNED NULL,
  new_assignee INT UNSIGNED NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (ticket_id) REFERENCES tickets(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id),
  FOREIGN KEY (old_assignee) REFERENCES users(id) ON DELETE SET NULL,
  FOREIGN KEY (new_assignee) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;
