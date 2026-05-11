# Sales Data Fetcher

## What This Does
Fetches sales data from PetPooja API and saves into a SQLite database.

## Requirements
- PHP 7.4 or higher
- PHP extensions enabled: cURL, PDO SQLite, SQLite3

## How To Run

Step 1 - Open terminal or CMD
Step 2 - Go to project folder:
         cd C:\sales_project
Step 3 - Run the script:
         php fetch_sales.php
Step 4 - Check that sales_data.db file is created in the folder

## Files
- fetch_sales.php  = main script
- sales_data.db    = database created after running script
- README.md        = this file

## Features
- Fetches data from API
- Saves to SQLite database
- Retries automatically if API fails (3 attempts)
- Shows clear success/error messages