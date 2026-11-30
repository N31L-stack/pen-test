# Simple local setup

This guide uses the **MySQL80** service already installed on your computer.

## The flow

**Browser → Apache/PHP → MySQL80**

- **Apache** serves the website.
- **MySQL80** stores the consultation submissions.
- **MySQL Workbench** is only used to set up the database.

Do not start XAMPP's **MySQL** button. It starts a second database server that conflicts with MySQL80.

## 1. Start Apache

1. Open **XAMPP Control Panel**.
2. Click **Start** beside **Apache**.
3. Leave XAMPP's **MySQL** button stopped. MySQL80 should remain running.

## 2. Create the database tables

1. On the Workbench home screen, double-click **Local instance MySQL80** (the connection showing `root` and `localhost:3306`).
2. Enter the MySQL `root` password you chose when MySQL Server was installed. `root` is the database administrator here; this is not the website admin password or the `technocom_app` password.
3. In Workbench, open **File → Open SQL Script**.
4. Open `C:\xampp\htdocs\technocom\schema.sql`.
5. Click the lightning-bolt **Execute** button to run the whole script.

This creates the `technocom_lab` database and its `inquiries` and `admin_users` tables.

## 3. Create the website's database account

In Workbench, open a new SQL tab. Paste this SQL, replacing the example password with your own unique password made from letters and numbers:

```sql
CREATE USER 'technocom_app'@'localhost' IDENTIFIED BY 'replace-with-your-unique-password';
GRANT INSERT, SELECT ON technocom_lab.inquiries TO 'technocom_app'@'localhost';
GRANT SELECT, INSERT ON technocom_lab.admin_users TO 'technocom_app'@'localhost';
```

Click the lightning-bolt **Execute** button. Keep this password handy; you will enter it in the next steps.

**Important:** this is the `technocom_app` database password. Use that exact same password in Apache's `DB_PASSWORD` setting in Step 4 and at the first password prompt in Step 5. It is not the MySQL `root` password or the website admin password.

If Workbench says this user already exists, run this instead, using the same new password:

```sql
ALTER USER 'technocom_app'@'localhost' IDENTIFIED BY 'your-unique-password';
GRANT INSERT, SELECT ON technocom_lab.inquiries TO 'technocom_app'@'localhost';
GRANT SELECT, INSERT ON technocom_lab.admin_users TO 'technocom_app'@'localhost';
```

## 4. Connect Apache to MySQL80

1. Open `C:\xampp\apache\conf\httpd.conf` in Notepad.
2. Add these lines at the bottom. Replace the example value with the database-account password from Step 3. This is **not** the admin website password from Step 5. The value must not be left as `replace-with-your-unique-password`.

   ```
   SetEnv DB_HOST 127.0.0.1
   SetEnv DB_PORT 3306
   SetEnv DB_NAME technocom_lab
   SetEnv DB_USER technocom_app
   SetEnv DB_PASSWORD replace-with-your-unique-password
   ```

3. Save the file.
4. In XAMPP, click **Stop** and then **Start** beside Apache. Leave MySQL80 running.

## 5. Create the admin login

1. Open **PowerShell**.
2. Copy and run this block. At the first prompt, enter the exact `technocom_app` database password set in Step 3. At the second prompt, choose a separate website admin password of 14–72 characters. Change `admin` if you want another username.

   ```powershell
   Set-Location 'C:\xampp\htdocs\technocom'
   $env:DB_HOST = '127.0.0.1'
   $env:DB_PORT = '3306'
   $env:DB_NAME = 'technocom_lab'
   $env:DB_USER = 'technocom_app'
   $secret = Read-Host 'Database account password from Step 3' -AsSecureString
   $env:DB_PASSWORD = [Net.NetworkCredential]::new('', $secret).Password
   $env:ADMIN_USERNAME = 'admin'
   $secret = Read-Host 'New admin password (14–72 characters)' -AsSecureString
   $env:ADMIN_INITIAL_PASSWORD = [Net.NetworkCredential]::new('', $secret).Password
   & 'C:\xampp\php\php.exe' 'C:\xampp\htdocs\technocom\scripts\create-admin.php'
   Remove-Item Env:DB_PASSWORD, Env:ADMIN_INITIAL_PASSWORD, Env:ADMIN_USERNAME
   Remove-Variable secret -ErrorAction SilentlyContinue
   ```

3. Check that PowerShell says `Initial administrator created.`

The admin password is stored as a hash, not as plain text. The script creates only the first admin.

## 6. Open and try the site

1. In your browser, open `http://localhost/technocom/`.
2. Submit a consultation using dummy name, email, and address details.
3. Open **Operations Portal** and sign in with the admin username and password from Step 5.
4. Click **Consultation Admin Dashboard** to view the submitted consultation.

## If something fails

- **Apache will not start:** close the XAMPP Control Panel and reopen it, then try again.
- **MySQL80 is stopped:** open Windows **Services**, find **MySQL80**, and start it. Do not start XAMPP's MySQL button as well.
- **The form or dashboard cannot connect:** confirm MySQL80 is running, `DB_PASSWORD` in Step 4 matches the `technocom_app` password from Step 3 (not the website admin password), and Apache was restarted.
- **The connection says “Access denied for user `technocom_app`” (MySQL error 1045):** in Workbench, connect as `root` and set a new database-account password:

  ```sql
  ALTER USER 'technocom_app'@'localhost' IDENTIFIED BY 'your-new-database-password';
  GRANT INSERT, SELECT ON technocom_lab.inquiries TO 'technocom_app'@'localhost';
  GRANT SELECT, INSERT ON technocom_lab.admin_users TO 'technocom_app'@'localhost';
  ```

  Then put that exact same password after `DB_PASSWORD` in `httpd.conf`, save the file, and restart Apache. Do not use the website admin password here.
- **The admin setup script reports SQLSTATE `42000` or a permission error:** in Workbench, connect as your MySQL administrator (not `technocom_app`) and run:

  ```sql
  GRANT SELECT, INSERT ON technocom_lab.admin_users TO 'technocom_app'@'localhost';
  GRANT INSERT, SELECT ON technocom_lab.inquiries TO 'technocom_app'@'localhost';
  ```

  Then rerun Step 5. The script needs these permissions to check and create the first admin.
- **The admin setup script reports another error:** check its full error message, confirm the tables exist, and verify the database-account password from Step 3.

Use dummy data and keep the site local. The dashboard displays consultation submissions; it does not execute SQL entered by visitors.
