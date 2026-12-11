# BEACON mobile app (residents + responders)

One Expo app. The account's role decides which screens open:
residents get Home / My Reports / Alerts / Profile, responders get Incidents / Map / Alerts / Profile.
It talks to the PHP API in `../api` (MySQL database `beacon`).

## Run it on your phone (Expo Go)
1. XAMPP: start **Apache** and **MySQL**.
2. First time only: open http://localhost/Beacon/setup.php and press the button (creates the `beacon` database with sample data).
3. In this folder:
   ```
   npm install
   npx expo start
   ```
4. Phone on the **same Wi-Fi** as the PC. Scan the QR code with Expo Go.
   If the app can't reach the server, allow Apache (port 80) through Windows Firewall,
   or tap **Change** under the login button and enter `http://<your PC's IP>/Beacon/api`.

Demo logins (password `Beacon@2026`): `resident@beacon.ph`, `responder@beacon.ph`.

## Notes
- New-incident alerts for responders use 10-second polling while the app is open.
  Real push notifications need a development build (`npx eas-cli init`, then `npx expo run:android`), because Expo Go doesn't support remote push on Android.
- Browser preview: `EXPO_BASE_URL=/Beacon/mobile-preview npx expo export --platform web`, then copy `dist/` to `../mobile-preview`.
