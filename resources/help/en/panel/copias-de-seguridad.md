---
title: Backups
summary: See, download and delete backups, and keep one off the server.
order: 14
---
## What a backup contains

A ZIP file with the database (products, orders, customers, settings) and the uploaded files (photos, logo,
payment receipts). One is made each day. Only people with the **Backups** permission can see them, because they
contain all your customers' data.

## In My store → Backups

- **Create backup now**: useful before a big change.
- **Download**: saves the ZIP to your device. Each download is recorded in **Activity**.
- **Delete**: removes a backup. The last one left cannot be deleted.
- **How many backups to keep**: for example, 14 keeps the last two weeks. Older ones are deleted automatically.

## Keep a copy off the server

If the server breaks or is lost, the backups on it are lost too. That is why you should keep another one
somewhere else. The store copies each backup to the folder set in `STORE_BACKUPS_COPY_PATH` (in the `.env` file).
That folder can be:

- **Another drive** in the same computer (for example a second M.2 or a USB drive).
- **A Google Drive folder** synced with the "Google Drive for desktop" app. What the store saves there is uploaded
  to your Drive automatically.
- A network drive (NAS).

With Docker, the folder on your computer has to be mounted inside the container. The steps are in
`docs/PUBLICAR.md`, "Copias de seguridad" section. When it works, this page shows **Active** and each backup is
marked **Off the server: ✓ Yes**.

## To restore

Unzip the file. The database is in `database/` and the files in `files/`. The full steps are in
`docs/PUBLICAR.md`. Try a restore once, on another machine, before you need it.
