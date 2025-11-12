# YoPrint CSV Upload System

A Laravel application for uploading and processing CSV files with real-time status updates.

## Features

- ✅ Idempotent file uploads (SHA256 hash-based)
- ✅ UPSERT functionality (row-level updates based on UNIQUE_KEY)
- ✅ Background processing with Laravel Horizon
- ✅ UTF-8 character cleaning
- ✅ Real-time progress updates
- ✅ Comprehensive error handling

## Requirements

- PHP 8.1+
- Composer
- Redis
- SQLite

## Installation
```bash
# 1. Install dependencies
composer install

# 2. Generate application key
php artisan key:generate

# 3. Create SQLite database
# (already exists in database/database.sqlite)

# 4. Run migrations
php artisan migrate

# 5. Install Horizon
php artisan horizon:install
```

## Running the Application

Open 3 separate terminal windows:
```bash
# Terminal 1: Start Redis
redis-server

# Terminal 2: Start Horizon (queue worker)
php artisan horizon

# Terminal 3: Start Laravel server
php artisan serve
```

Then visit: http://localhost:8000

## CSV File Format
```csv
UNIQUE_KEY,PRODUCT_TITLE,PRODUCT_DESCRIPTION,STYLE#,SANMAR_MAINFRAME_COLOR,SIZE,COLOR_NAME,PIECE_PRICE
ABC123,T-Shirt,Cotton shirt,TS001,Blue,M,Navy Blue,29.99
DEF456,Hoodie,Warm hoodie,HD002,Red,L,Crimson,49.99
```

## How It Works

1. **Upload**: User uploads CSV file
2. **Hash Check**: System checks if file was already uploaded (idempotent)
3. **Queue**: File processing is queued as a background job
4. **Process**: Worker processes CSV in chunks
5. **UPSERT**: For each row:
   - If UNIQUE_KEY exists → Update row
   - If UNIQUE_KEY is new → Create row
6. **Notify**: Real-time updates via polling

## Testing
```bash
php artisan test
```

## Deployment (Railway.app)

1. Push to GitHub
2. Connect Railway to your repository
3. Add Redis service in Railway
4. Set environment variables in Railway dashboard
5. Deploy!

See Procfile and 
ixpacks.toml for deployment configuration.

## Project Structure
```
app/
├── Models/
│   ├── Product.php
│   └── FileUpload.php
├── Jobs/
│   └── ProcessCsvUpload.php
├── Events/
│   └── FileUploadStatusChanged.php
└── Http/Controllers/
    └── FileUploadController.php
```

## License

MIT License
