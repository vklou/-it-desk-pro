USE it_desk_pro;

ALTER TABLE categories
  CHANGE name name_ar VARCHAR(100) NOT NULL,
  ADD name_en VARCHAR(100) NOT NULL DEFAULT '' AFTER name_ar;

ALTER TABLE departments
  CHANGE name name_ar VARCHAR(100) NOT NULL,
  ADD name_en VARCHAR(100) NOT NULL DEFAULT '' AFTER name_ar;

UPDATE categories SET name_en = CASE name_ar
  WHEN 'أجهزة' THEN 'Hardware'
  WHEN 'شبكات' THEN 'Network'
  WHEN 'برامج' THEN 'Software'
  WHEN 'حسابات وصلاحيات' THEN 'Accounts & Access'
  WHEN 'طابعات' THEN 'Printers' END;

UPDATE departments SET name_en = CASE name_ar
  WHEN 'الموارد البشرية' THEN 'Human Resources'
  WHEN 'المالية' THEN 'Finance'
  WHEN 'تقنية المعلومات' THEN 'Information Technology'
  WHEN 'الخدمات العامة' THEN 'General Services' END;

UPDATE users SET full_name = 'System Admin' WHERE email = 'admin@example.com';
