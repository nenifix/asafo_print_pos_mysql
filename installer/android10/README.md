# Asafo Print POS — Android 10 test build

This is the Android 10+ offline edition (`minSdk 29`). It uses the device's native SQLite database and does not require the Windows or Laravel server.

Included in the first test package:

- Digital Press, Large Format, Retail Items, DTF Printing and Optional Services
- the current desktop catalog and prices
- optional clients and walk-in sales
- submitted sales, receipt printing/Save as PDF and analytics
- Developer, Admin and Staff permissions
- backend-only catalog price editing
- optional HTTPS sync to `api.nenifix.com`; sync is off by default and offline records remain queued after a failed connection

The test APK is signed with a development key. A private production signing key must be created and securely retained before store or customer distribution.
