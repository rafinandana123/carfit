-- Data awal CarFit: merek dan mobil (diambil dari data asli proyek)
USE carfit;

INSERT IGNORE INTO brands (name, is_base) VALUES
  ('Audi', 1),
  ('BMW', 1),
  ('Chery', 1),
  ('Daihatsu', 1),
  ('Honda', 1),
  ('Hyundai', 1),
  ('Isuzu', 1),
  ('Kia', 1),
  ('Lexus', 1),
  ('Mazda', 1),
  ('Mercedes-Benz', 1),
  ('Mitsubishi', 1),
  ('Nissan', 1),
  ('Suzuki', 1),
  ('Toyota', 1),
  ('Volkswagen', 1),
  ('Wuling', 1);

INSERT IGNORE INTO cars (slug, brand_id, name, year, body_type, cond_type, energy, price, kmpl, energy_price, tax, service, reserve, initial_cost, status)
SELECT 'avanza-2020', id, 'Avanza 1.3 G M/T', 2020, 'MPV', 'Bekas', 'Bensin', 150000000, 15, 10000, 2500000, 1500000, 800000, 3000000, 'published' FROM brands WHERE name = 'Toyota';
INSERT IGNORE INTO cars (slug, brand_id, name, year, body_type, cond_type, energy, price, kmpl, energy_price, tax, service, reserve, initial_cost, status)
SELECT 'brio-2021', id, 'Brio Satya 1.2', 2021, 'Hatchback', 'Bekas', 'Bensin', 135000000, 18, 10000, 2200000, 1300000, 700000, 3000000, 'published' FROM brands WHERE name = 'Honda';
INSERT IGNORE INTO cars (slug, brand_id, name, year, body_type, cond_type, energy, price, kmpl, energy_price, tax, service, reserve, initial_cost, status)
SELECT 'ertiga-2020', id, 'Ertiga 1.5 GX', 2020, 'MPV', 'Bekas', 'Bensin', 145000000, 16, 10000, 2800000, 1600000, 800000, 3000000, 'published' FROM brands WHERE name = 'Suzuki';
INSERT IGNORE INTO cars (slug, brand_id, name, year, body_type, cond_type, energy, price, kmpl, energy_price, tax, service, reserve, initial_cost, status)
SELECT 'xenia-2019', id, 'Xenia 1.3 R', 2019, 'MPV', 'Bekas', 'Bensin', 125000000, 15, 10000, 2200000, 1400000, 800000, 3000000, 'published' FROM brands WHERE name = 'Daihatsu';
INSERT IGNORE INTO cars (slug, brand_id, name, year, body_type, cond_type, energy, price, kmpl, energy_price, tax, service, reserve, initial_cost, status)
SELECT 'agya-2022', id, 'Agya 1.2 G M/T', 2022, 'Hatchback', 'Bekas', 'Bensin', 115000000, 19, 10000, 1900000, 1100000, 600000, 3000000, 'published' FROM brands WHERE name = 'Toyota';
INSERT IGNORE INTO cars (slug, brand_id, name, year, body_type, cond_type, energy, price, kmpl, energy_price, tax, service, reserve, initial_cost, status)
SELECT 'ayla-2024', id, 'Ayla 1.0 X', 2024, 'Hatchback', 'Baru', 'Bensin', 170000000, 21, 10000, 2000000, 1000000, 500000, 12000000, 'published' FROM brands WHERE name = 'Daihatsu';
INSERT IGNORE INTO cars (slug, brand_id, name, year, body_type, cond_type, energy, price, kmpl, energy_price, tax, service, reserve, initial_cost, status)
SELECT 'jazz-2018', id, 'Jazz RS CVT', 2018, 'Hatchback', 'Bekas', 'Bensin', 190000000, 14, 10000, 3200000, 1900000, 1200000, 3000000, 'published' FROM brands WHERE name = 'Honda';
INSERT IGNORE INTO cars (slug, brand_id, name, year, body_type, cond_type, energy, price, kmpl, energy_price, tax, service, reserve, initial_cost, status)
SELECT 'xpander-2021', id, 'Xpander GLS A/T', 2021, 'MPV', 'Bekas', 'Bensin', 220000000, 14, 10000, 3600000, 2000000, 1200000, 3500000, 'published' FROM brands WHERE name = 'Mitsubishi';
INSERT IGNORE INTO cars (slug, brand_id, name, year, body_type, cond_type, energy, price, kmpl, energy_price, tax, service, reserve, initial_cost, status)
SELECT 'innova-2019', id, 'Innova Reborn 2.4 G Diesel', 2019, 'MPV', 'Bekas', 'Diesel', 290000000, 12, 13500, 4800000, 2600000, 1600000, 4000000, 'published' FROM brands WHERE name = 'Toyota';
INSERT IGNORE INTO cars (slug, brand_id, name, year, body_type, cond_type, energy, price, kmpl, energy_price, tax, service, reserve, initial_cost, status)
SELECT 'airev-2023', id, 'Air EV Long Range', 2023, 'Hatchback', 'Baru', 'Listrik', 230000000, 10, 1700, 400000, 900000, 600000, 8000000, 'published' FROM brands WHERE name = 'Wuling';
