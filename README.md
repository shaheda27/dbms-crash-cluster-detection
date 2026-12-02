CRASH CLUSTER SYSTEM - 3-tier prototype
Client tier: browser | Application/Web tier: Apache + PHP | Enterprise tier: MySQL/MariaDB (phpMyAdmin)

SETUP (about 15 minutes)
1. Install XAMPP. In the XAMPP Control Panel click Start for Apache and for MySQL (both turn green).
2. Unzip crash_app.zip and copy the folder crash_app into C:\xampp\htdocs\
3. Open http://localhost/phpmyadmin  ->  click Import  ->  choose db.sql  ->  Go.
   (creates the database, 64 districts, 2011 population, road classes, weather types)
4. Still in phpMyAdmin: click the database crash_db  ->  Import  ->  choose real_data.sql  ->  Go.
   (loads the 47,680 real crash records; takes under a minute)
5. Open http://localhost/crash_app/seed.php once  (adds 90 dummy runs for 6 simulated future years).
6. Open http://localhost/crash_app/index.php  (input form).

EACH MEMBER, 30 TIMES
- Choose your name (top right).
- On the form enter 1-2 crash records (Add).
- Results page -> choose a DIFFERENT month in "Detect for month" -> Run detection now.

DATA USED
- Real crash records: Accident_Dataset_final (47,680 rows, 2007-2021)  -> table accident (reported_by = import)
- Boundaries: bangladesh_gdb (64 districts)                          -> table district
- Population: bangladesh_uscb_202107 (2011 census)                   -> table population
- Dummy data: only the 90 run results from seed.php (detection_run.is_simulated = 1)
See etl_summary.txt for how the real data was loaded. etl_real_data.py is the ETL script.
