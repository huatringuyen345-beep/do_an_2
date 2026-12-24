-- Separate the regular passenger fleet from the tour-coach fleet.
ALTER TABLE xe
  ADD COLUMN nhom_phan_bo ENUM('thuong','tour') NOT NULL DEFAULT 'thuong'
  AFTER ma_loai_xe;

ALTER TABLE xe
  ADD KEY idx_xe_nhom_phan_bo_trang_thai (nhom_phan_bo, trang_thai);
