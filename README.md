# 📁 Just Upload

A minimal PHP web app to upload, list and delete files. It has no framework, no database and no build step: just three PHP files and a folder.

> [!WARNING]
> **This is a vibe-coded app.** It was generated with an AI assistant (Claude) from a few short prompts. I reviewed it but didn't audit it in depth. It is meant as a small personal tool or a learning example, **not as production-ready software**. Use it at your own risk.

## Features

- Upload several files at once, by clicking or by drag & drop
- List uploaded files with their name, size and date
- Select files with checkboxes, or select them all, and delete them
- Show success and error messages after each action
- Clean UI built with [Tailwind CSS](https://tailwindcss.com) (loaded from its CDN)

## Security measures

- Uploaded file names are sanitized, and existing files are never overwritten: new uploads are renamed `name (1).ext`
- Server-side executable extensions are rejected (`.php`, `.phtml`, `.phar`, `.sh`, …)
- `uploads/.htaccess` disables PHP execution and directory listing on Apache
- CSRF tokens protect both the upload and the delete actions
- Deletion only works on files located directly inside `uploads/`, which prevents path traversal

> [!CAUTION]
> **There is no authentication.** Anyone who can reach the page can upload and delete files. If you expose it to the internet, put it behind some form of access control, such as HTTP basic auth, a VPN or a reverse proxy with auth.

## Project structure

```
.
├── index.php          # Upload form + file list
├── upload.php         # Handles uploads into uploads/
├── delete.php         # Deletes the selected files
├── uploads/
│   └── .htaccess      # Blocks script execution in uploads/
├── Dockerfile
└── .dockerignore
```

## Getting started

### With Docker (recommended)

Build the image:

```bash
docker build -t just-upload .
```

The upload size limit is 100 MB by default. To change it:

```bash
docker build --build-arg UPLOAD_MAX=500M -t just-upload .
```

Run the container:

```bash
docker run -d --name just-upload -p 8080:80 \
  -v just-upload-data:/var/www/html/uploads \
  just-upload
```

Then open <http://localhost:8080>.

Uploaded files are stored in the `just-upload-data` Docker volume, so they are kept when the container is removed or the image is rebuilt.

### With PHP's built-in server

Requires PHP 8.0 or later.

```bash
php -S localhost:8000
```

Then open <http://localhost:8000>.

> [!NOTE]
> The built-in server ignores `.htaccess` files. This is fine for local testing, but on a real server use Apache, or configure Nginx to deny script execution in `uploads/`.

### On a classic Apache + PHP host

Copy the files to your web root. Make sure `uploads/` is writable by the web server user and that `AllowOverride` is enabled, so that `uploads/.htaccess` is applied.

To accept larger files, increase `upload_max_filesize` and `post_max_size` in your `php.ini`.

## License

[MIT](https://opensource.org/licenses/MIT). Do whatever you want with it.
