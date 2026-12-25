# Parking Lot Management System (PLMS)

A student team project: a PHP and MySQL web app for booking parking at five sample lots on the University of Calgary campus. Drivers register, add vehicles, book and pay for slots, and pay overstay fines; admins manage lots and slots and see bookings, alerts and revenue reports. It runs locally in Docker.

![The search page, with free compact slots in Lot A for a Monday morning](docs/find-parking.png)

## Features

**Drivers** can register and sign in; add and edit vehicles; browse lots and check slot availability; book a slot, then extend or cancel the booking; pay for bookings (the payment is recorded in the database, no real payment is processed); view booking and payment history with receipts; and pay overstay fines.

**Admins** get a dashboard with charts, pages to manage lots and slots (slot type Compact, Large or Handicapped, hourly rate, status Available, Occupied or Reserved), a bookings list, overstay alerts, and revenue reports. There are two admin roles: a Super admin assigned to every lot and a lot admin assigned to some of them. An admin can only see and change the lots they're assigned to.

## Stack

PHP 8.4 on Apache with PDO, MySQL 8.0, Tailwind CSS 2 and Chart.js loaded from a CDN, and Docker Compose.

## Run it

You need Docker Desktop (on Windows, virtualization must be enabled in the BIOS).

1. Create a `.env` file in the project root. Docker Compose reads it for the database settings. The app's SQL scripts use the database name `parking_management`, so keep that value:

   ```bash
   MYSQL_ROOT_PASSWORD=change_me
   MYSQL_DATABASE=parking_management
   MYSQL_USER=plms
   MYSQL_PASSWORD=change_me_too
   ```

2. Build and start the containers:

   ```bash
   docker compose up --build
   ```

   This starts `db` (MySQL, port 3306) and `web` (Apache and PHP on http://localhost:8800). It also starts a `node` container meant to watch Tailwind styles, but the repo has no `package.json` or `input.css` for it, so it does nothing useful; the pages get their styles from the CDN.

3. On first start MySQL runs `scripts/init.sql`, which creates the tables. Then seed the data by opening these pages in order:
   - http://localhost:8800/init-db.php creates five lots (A to E) with 50 slots each.
   - http://localhost:8800/create-admin.php creates the two admin accounts.

   Run each once; running `init-db.php` again inserts the lots a second time. To start over, run `docker compose down -v` and start again.

4. Sign in at http://localhost:8800/login.php. The admin accounts are `admin@ucalgary.ca` (Super) and `lotadmin@ucalgary.ca`, both with password `admin123`. Register a new account to use the driver side.

`http://localhost:8800/db-test.php` shows the database connection details and tables if something goes wrong. To open a MySQL shell, run `docker exec -it db mysql -u root -p` and enter `MYSQL_ROOT_PASSWORD`.

## Check it

With the app running and the data seeded, this makes one normal booking and then sends the requests the app should refuse, like signing up as an admin, a form without its token, somebody else's vehicle, or two drivers paying for the same slot. It needs bash and curl.

```bash
bash tests/requests.sh
```

Each line it prints starts with `ok` or `FAIL`.

## Limitations

- This is a student project meant to run locally, not something to deploy. The setup pages (`init-db.php`, `create-admin.php`, `db-test.php`) are reachable without signing in, and the admin passwords are fixed in the code.
- The three sample users that `init.sql` inserts have plain-text passwords, so they cannot sign in; register new users instead.
- Nothing ends a booking when its time is up. It stays Active and its slot stays Occupied until an admin sets the slot back to Available.
- Nothing creates an overstay alert either. The fine and alert pages work, but only on rows you add to `overstay_alerts` by hand.
- The schema has an `event_reservations` table, but no page uses it yet.
- Password reset links go through PHP's `mail()`, which the web container does not configure, so nothing is delivered and password reset does not work locally.
