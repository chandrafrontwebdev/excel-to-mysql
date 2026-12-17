# Excel to MySQL — CSV/XLSX Import Tool

A small developer-style web tool that imports spreadsheet data into a MySQL table: upload a CSV or XLSX file, preview the rows, map the columns to the target table, detect duplicates, and get a row-by-row import report.

Built with plain PHP and MySQL, no framework and no Composer dependencies. The XLSX reader is hand-written on top of `ZipArchive` + `SimpleXML`, so it works on shared hosting where installing packages is not an option.

## Features

- Upload `.csv` (comma or semicolon delimited) and `.xlsx` (first sheet), up to 5 MB / 2,000 rows
- Row preview before anything touches the database
- Column mapping with auto-detection of common header names (`sku`, `nama`, `harga`, `stok`, plus English aliases)
- Duplicate detection by a chosen unique key (`sku` or `nama`), both against the database and within the file itself
- Skip or update mode for duplicates
- Whole import runs in a single transaction — it either lands completely or rolls back
- Import report with inserted / updated / skipped / error counts and a per-row log with row numbers
- Browse, search, and filter the imported data
- Export the table back to CSV
- Sample CSV included (with intentional duplicates and bad rows so the detection is visible immediately)
- Seeded demo data, so the table never opens empty
- Simple demo password gate (session-based) in front of every page

## Target table

The demo imports into `tb_produk`:

| Column | Type | Notes |
| --- | --- | --- |
| `sku` | VARCHAR(50) UNIQUE | product code |
| `nama` | VARCHAR(150) | product name |
| `kategori` | VARCHAR(80) | category |
| `harga` | DECIMAL(14,2) | price |
| `stok` | INT | stock |

Import history is recorded in `tb_import_log`.

## Run locally (XAMPP)

1. Copy this folder into `htdocs` (or serve it with `php -S localhost:8000`).
2. Import `db_excel_to_mysql.sql` through phpMyAdmin — it creates the database, tables, and seed data.
3. `koneksi.php` already defaults to `localhost` / `root` / empty password / `db_excel_to_mysql`.
4. Open the folder in your browser, log in with the demo password **`demo123`**, and try importing `sample-products.csv`.

## Deploy to shared hosting (InfinityFree etc.)

1. Create a MySQL database in the hosting panel and import `db_excel_to_mysql.sql` (remove the `CREATE DATABASE` / `USE` lines if the panel already selected your database).
2. Upload all files to `htdocs`.
3. Copy `koneksi.example.php` over `koneksi.php` and fill in the host, username, password, and database name from the panel.

## Notes

- Every page sits behind a simple demo password gate: password **`demo123`** (bcrypt hash in `auth.php`, session-based, with a logout link). The password is documented openly on purpose — it only keeps random visitors from trashing the demo data, it is not real security. Change the hash in `auth.php` and add proper user accounts before using this on real data.
- XLSX support reads the first worksheet and shared/inline strings; formulas are read as their cached values. It needs PHP's `zip` extension (standard on InfinityFree and XAMPP); without it, XLSX uploads are rejected and CSV still works.

## License

MIT — see [LICENSE](LICENSE).
