# ADR Card Validator Testdatenbank-API

Minimalistische PHP-API für den ADR Card Validator. Die API ist ohne Composer-Abhängigkeiten lauffähig und eignet sich für Hetzner Webhosting oder einen einfachen Hetzner-Server mit PHP und MySQL/MariaDB.

## Endpoint

```http
GET /cards/{cardUid}/status
```

Beispiel:

```bash
curl https://api.hdt-express.de/cards/048F3D8AD91F90/status
```

Erwartetes JSON:

```json
{
  "cardUid": "048F3D8AD91F90",
  "status": "VALID",
  "holderName": "Testkarte",
  "validUntil": "2027-12-31",
  "reason": "Testkarte gültig"
}
```

## Dateien

```text
/public/index.php          Front Controller der API
/public/.htaccess          Apache-Rewrite-Regeln für Hetzner/Webhosting
/config/config.example.php Beispielkonfiguration
/config/config.php         Lokale Konfiguration, wird nicht committed
/sql/schema.sql            Datenbankschema
/sql/seed.sql              Testdaten
/README.md                 Diese Anleitung
```

## Installation bei Hetzner

### 1. Datenbank anlegen

1. Im Hetzner konsoleH/Webhosting-Panel anmelden.
2. Eine neue MySQL/MariaDB-Datenbank anlegen.
3. Datenbankname, Benutzername, Passwort und Host notieren.
   - Häufig ist der Host `localhost`.
   - Bei manchen Hetzner-Tarifen wird ein separater Datenbankhost angezeigt.

### 2. Dateien hochladen

Lade dieses Projekt auf den Webspace oder Server hoch, zum Beispiel nach:

```text
/www/adr-card-api
```

Wichtig: Der öffentliche Document Root muss später auf das Verzeichnis `public` zeigen.

### 3. Schema importieren

Importiere `sql/schema.sql` in die angelegte Datenbank, zum Beispiel über phpMyAdmin oder die Konsole:

```bash
mysql -h localhost -u DB_USER -p DB_NAME < sql/schema.sql
```

### 4. Testdaten importieren

Importiere anschließend die Seed-Daten:

```bash
mysql -h localhost -u DB_USER -p DB_NAME < sql/seed.sql
```

### 5. Konfiguration erstellen

Kopiere die Beispielkonfiguration:

```bash
cp config/config.example.php config/config.php
```

Trage danach die echten Datenbank-Zugangsdaten in `config/config.php` ein:

```php
<?php

return [
    'database' => [
        'host' => 'localhost',
        'port' => 3306,
        'name' => 'DB_NAME',
        'user' => 'DB_USER',
        'password' => 'DB_PASSWORD',
        'charset' => 'utf8mb4',
    ],

    'api_key' => null,
];
```

`config/config.php` enthält sensible Zugangsdaten und ist deshalb in `.gitignore` eingetragen.

### 6. Optionalen API-Key aktivieren

Für den MVP kann der API-Key deaktiviert bleiben:

```php
'api_key' => null,
```

Wenn ein API-Key genutzt werden soll, trage einen geheimen Wert ein:

```php
'api_key' => 'ein-geheimer-api-key',
```

Requests müssen dann den Header `X-Api-Key` senden:

```bash
curl -H 'X-Api-Key: ein-geheimer-api-key' \
  https://api.hdt-express.de/cards/048F3D8AD91F90/status
```

### 7. Document Root setzen

Setze im Hetzner Webhosting oder im Webserver-VHost den Document Root auf:

```text
/www/adr-card-api/public
```

Dadurch ist nur `public/index.php` direkt über das Web erreichbar. `config` und `sql` liegen außerhalb des Document Roots.

Bei Apache muss URL-Rewriting auf `public/index.php` zeigen, wenn der Server nicht automatisch alle Requests an `index.php` weiterleitet. Die mitgelieferte `public/.htaccess` leitet API-Requests an `public/index.php` weiter und sieht so aus:

```apacheconf
RewriteEngine On
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^ index.php [QSA,L]
```

## Testaufrufe

### Gültige Karte

```bash
curl https://api.hdt-express.de/cards/048F3D8AD91F90/status
```

Antwort:

```json
{
  "cardUid": "048F3D8AD91F90",
  "status": "VALID",
  "holderName": "Testkarte",
  "validUntil": "2027-12-31",
  "reason": "Testkarte gültig"
}
```

### Abgelaufene Karte

```bash
curl https://api.hdt-express.de/cards/04ABCDEF123456/status
```

Antwort:

```json
{
  "cardUid": "04ABCDEF123456",
  "status": "EXPIRED",
  "holderName": "Abgelaufene Testkarte",
  "validUntil": "2024-12-31",
  "reason": "Karte abgelaufen"
}
```

### Gesperrte Karte

```bash
curl https://api.hdt-express.de/cards/04112233445566/status
```

Antwort:

```json
{
  "cardUid": "04112233445566",
  "status": "REVOKED",
  "holderName": "Gesperrte Testkarte",
  "validUntil": "2027-12-31",
  "reason": "Karte gesperrt"
}
```

### Unbekannte Karte

```bash
curl -i https://api.hdt-express.de/cards/04FFFFFFFFFFFF/status
```

Antwort mit HTTP 404:

```json
{
  "status": "UNKNOWN",
  "reason": "Karte nicht gefunden"
}
```

### Ungültige Karten-ID

```bash
curl -i https://api.hdt-express.de/cards/keine-hex-id/status
```

Antwort mit HTTP 400:

```json
{
  "status": "INVALID_REQUEST",
  "reason": "Ungültige Karten-ID"
}
```

## Sicherheitsdetails

- Datenbankzugangsdaten werden nur in `config/config.php` gespeichert und nicht committed.
- Datenbankabfragen verwenden Prepared Statements via PDO.
- Alle Antworten setzen `Content-Type: application/json; charset=utf-8`.
- PHP-Fehlerdetails werden nicht im JSON-Response ausgegeben.
- Optional kann ein API-Key über den Header `X-Api-Key` erzwungen werden.
