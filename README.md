# TSA Frontend — Realistic Marketplace Catalog

The demo catalog now uses meaningful, real-world marketplace product names and categories rather than invented product names such as "TSA Nova V2".

Examples include:
- 5G Android smartphones, camera phones and fast-charging phones
- Men's shirts, jeans, polos, hoodies and women's kurtas/tops
- TWS earbuds, Bluetooth speakers, headphones, keyboards, mice and power banks
- Cookware, bedsheets, pillows, lamps, storage racks and bottles
- Face serum, sunscreen, shampoo, makeup and hair-care products
- Rice, atta, cooking oil, tea, oats, coffee, spices and snacks
- Running shoes, yoga mats, dumbbells, cricket bats and footballs
- Mixer grinders, irons, fans, induction cooktops and vacuum cleaners
- Suitcases, backpacks, adapters, passport wallets and packing cubes
- Building blocks, puzzles, board games, art kits and science kits

These are generic marketplace-style catalog names, not claims that TSA sells specific branded products. Replace demo listings with your actual inventory before launch.

## Run locally with XAMPP

1. Put this project in `C:\xampp\htdocs\tsa-shop`.
2. Start Apache and MySQL from the XAMPP Control Panel.
3. Open `http://localhost/phpmyadmin`.
   - For a new installation, import `database.sql`; it creates and seeds `tsa_shop`.
   - For an existing TSA Shop database, back it up and import `database_upgrade.sql` to update the schema without dropping its tables or rows.
   - Then import `database_products.sql` to add the reference product catalog. It is safe to run again and does not remove other products.
4. Open `http://localhost/tsa-shop/test_db.php` to verify the PHP-to-MySQL connection.

The default connection in `config/database.php` uses `localhost`, database `tsa_shop`, and XAMPP's default `root` account with an empty password.

## Production deployment

1. Copy `.env.example` to `.env` and set `APP_ENV=production`, `APP_URL=https://your-domain`, database credentials, and all enabled payment, shipping, and notification provider secrets.
2. Use a dedicated MySQL account with least-privilege access and import `database.sql` or `database_upgrade.sql`.
3. Deploy behind HTTPS. The `.htaccess` redirect requires Apache `mod_rewrite`; configure the same redirect at the web-server or CDN layer if Apache modules are unavailable.
4. Replace demo/reference inventory and verify business, privacy, payment, refund, shipping, and support details.
5. Schedule `scripts\backup_database.ps1` and keep backups outside the public web root.
6. Start the PHP server or Apache site, then run `scripts\smoke_test.ps1 -BaseUrl https://your-domain`.

Never commit `.env`, provider secrets, database dumps, or private logs.
